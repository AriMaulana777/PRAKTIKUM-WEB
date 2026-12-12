<?php

namespace App\Actions\Orders;

use App\Enums\ItemStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Customer;
use App\Models\ItemStatusHistory;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Service;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\OrderNumberGenerator;
use App\Services\PricingService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Logika inti OrderController::store (modul 3, langkah 4) — dipakai bersama oleh
 * endpoint HTTP `POST /orders` dan form Livewire, supaya aturannya satu tempat.
 *
 * $data: branch_id, customer_id, items[{service_id, quantity, item_notes}],
 *        estimated_completion_at (opsional), notes (opsional),
 *        discount_amount / additional_fee (opsional, fitur Pertemuan 7; default 0).
 * Harga TIDAK diterima dari browser: server menghitung ulang lewat PricingService.
 */
class CreateOrder
{
    public function __construct(
        private PricingService $pricing,
        private OrderNumberGenerator $numberGenerator,
    ) {}

    public function handle(User $user, array $data): Order
    {
        $branchId = (int) $data['branch_id'];

        abort_unless($user->hasBranchAccess($branchId), 403, 'Anda tidak memiliki akses ke cabang tersebut.');

        // Pastikan customer valid dan aktif
        $customer = Customer::where('is_active', true)->findOrFail((int) $data['customer_id']);

        return DB::transaction(function () use ($user, $data, $branchId, $customer) {
            // 1) Generate nomor nota di dalam transaksi (row lock)
            $orderNumber = $this->numberGenerator->generate($branchId);

            // 2) Muat semua service yang dipakai
            $items = array_values($data['items'] ?? []);
            $serviceIds = collect($items)->pluck('service_id')->unique()->values();
            $services = Service::with('category')->whereIn('id', $serviceIds)->get()->keyBy('id');

            if (empty($items)) {
                throw ValidationException::withMessages(['items' => 'Tambahkan minimal satu item ke order.']);
            }

            // 3) Validasi + hitung harga di server (jangan percaya browser)
            $subtotal = 0;
            $maxHours = 0;
            $preparedItems = [];

            foreach ($items as $index => $row) {
                $service = $services->get((int) ($row['service_id'] ?? 0));

                if (!$service) {
                    throw ValidationException::withMessages([
                        "items.$index.service_id" => 'Layanan tidak ditemukan pada item #'.($index + 1),
                    ]);
                }

                if (!$service->is_active || !$service->category?->is_active) {
                    throw ValidationException::withMessages([
                        "items.$index.service_id" => 'Layanan "'.$service->name.'" sudah tidak aktif.',
                    ]);
                }

                $qty = (float) ($row['quantity'] ?? 0);

                if ($qty <= 0) {
                    throw ValidationException::withMessages([
                        "items.$index.quantity" => 'Jumlah/berat harus lebih dari nol.',
                    ]);
                }

                // Validasi minimum
                if ($qty + 1e-9 < (float) $service->minimum_quantity) {
                    throw ValidationException::withMessages([
                        "items.$index.quantity" => sprintf(
                            'Jumlah minimum untuk "%s" adalah %s %s.',
                            $service->name,
                            $this->trimNumber($service->minimum_quantity),
                            $service->unit
                        ),
                    ]);
                }

                // Validasi step (dalam mili untuk menghindari floating point)
                $qtyMil = (int) round($qty * 1000);
                $stepMil = (int) round((float) $service->quantity_step * 1000);

                if ($stepMil > 0 && $qtyMil % $stepMil !== 0) {
                    throw ValidationException::withMessages([
                        "items.$index.quantity" => sprintf(
                            'Jumlah "%s" harus kelipatan %s %s.',
                            $service->name,
                            $this->trimNumber($service->quantity_step),
                            $service->unit
                        ),
                    ]);
                }

                $unitPrice = $this->pricing->priceFor($branchId, $service->id);

                // Subtotal dibulatkan ke rupiah terdekat
                $lineSubtotal = (int) round($unitPrice * $qty);
                $subtotal += $lineSubtotal;
                $maxHours = max($maxHours, (int) $service->estimated_hours);

                $preparedItems[] = [
                    'service_id' => $service->id,
                    'service_name_snapshot' => $service->name,
                    'unit_snapshot' => $service->unit,
                    'quantity' => $qty,
                    'unit_price' => $unitPrice,
                    'discount_amount' => 0,
                    'additional_fee' => 0,
                    'subtotal' => $lineSubtotal,
                    'status' => OrderItem::STATUS_RECEIVED,
                    'item_notes' => $row['item_notes'] ?? null,
                ];
            }

            $discount = (int) ($data['discount_amount'] ?? 0);
            $fee = (int) ($data['additional_fee'] ?? 0);

            if ($discount < 0 || $fee < 0 || $discount > $subtotal) {
                throw ValidationException::withMessages([
                    'discount_amount' => 'Diskon tidak valid (tidak boleh melebihi subtotal).',
                ]);
            }

            $estimated = !empty($data['estimated_completion_at'])
                ? Carbon::parse($data['estimated_completion_at'])
                : now()->addHours($maxHours ?: 48);

            $order = Order::create([
                'branch_id' => $branchId,
                'customer_id' => $customer->id,
                'order_number' => $orderNumber,
                'received_at' => now(),
                'estimated_completion_at' => $estimated,
                'status' => OrderStatus::Received,
                'payment_status' => PaymentStatus::Unpaid,
                'subtotal' => $subtotal,
                'discount_amount' => $discount,
                'additional_fee' => $fee,
                'tax_amount' => 0,
                'total_amount' => $subtotal - $discount + $fee,
                'notes' => $data['notes'] ?? null,
                'created_by' => $user->id,
            ]);

            foreach ($preparedItems as $item) {
                $created = $order->items()->create($item);

                // Pertemuan 4: histori status awal item
                ItemStatusHistory::create([
                    'order_item_id' => $created->id,
                    'from_status' => null,
                    'to_status' => ItemStatus::Received,
                    'note' => 'Item diterima',
                    'changed_by' => $user->id,
                ]);
            }

            if ($discount > 0) {
                AuditLogger::log('order.discount', $order, null, [
                    'subtotal' => $subtotal,
                    'discount_amount' => $discount,
                ]);
            }

            return $order;
        });
    }

    private function trimNumber(mixed $value): string
    {
        return rtrim(rtrim(number_format((float) $value, 3, '.', ''), '0'), '.');
    }
}
