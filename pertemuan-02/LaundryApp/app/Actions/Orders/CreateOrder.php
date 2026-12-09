<?php

namespace App\Actions\Orders;

use App\Enums\ItemStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\ItemStatusHistory;
use App\Models\Order;
use App\Models\Service;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\NumberSequenceService;
use App\Services\PricingService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CreateOrder
{
    public function __construct(
        private PricingService $pricing,
        private NumberSequenceService $numbers,
    ) {}

    /**
     * $data: branch_id, customer_id, items[{service_id, quantity, item_notes}],
     *        discount_amount, additional_fee, notes.
     * Harga TIDAK diterima dari browser: selalu dihitung ulang di server.
     */
    public function handle(User $user, array $data): Order
    {
        $branchId = (int) $data['branch_id'];

        abort_unless($user->hasBranchAccess($branchId), 403, 'Anda tidak memiliki akses ke cabang tersebut.');

        return DB::transaction(function () use ($user, $data, $branchId) {
            $branch = Branch::where('is_active', true)->findOrFail($branchId);
            $customer = Customer::findOrFail($data['customer_id']);
            $now = now();

            $lines = [];
            $subtotal = 0;
            $maxHours = 0;

            foreach (array_values($data['items'] ?? []) as $i => $line) {
                $service = Service::find($line['service_id'] ?? null);

                if (!$service || !$this->pricing->isAvailable($branchId, $service->id, $now)) {
                    throw ValidationException::withMessages([
                        "items.$i.service_id" => 'Layanan tidak aktif atau tidak tersedia di cabang ini.',
                    ]);
                }

                $qty = round((float) ($line['quantity'] ?? 0), 3);
                $this->assertQuantity($i, $service, $qty);

                $price = $this->pricing->priceFor($branchId, $service->id, $now);
                $lineSubtotal = (int) round($qty * $price);
                $subtotal += $lineSubtotal;
                $maxHours = max($maxHours, (int) $service->estimated_hours);

                $lines[] = [
                    'service' => $service,
                    'qty' => $qty,
                    'price' => $price,
                    'subtotal' => $lineSubtotal,
                    'notes' => $line['item_notes'] ?? null,
                ];
            }

            if (empty($lines)) {
                throw ValidationException::withMessages(['items' => 'Order minimal memiliki satu item.']);
            }

            $discount = (int) ($data['discount_amount'] ?? 0);
            $fee = (int) ($data['additional_fee'] ?? 0);

            if ($discount < 0 || $fee < 0 || $discount > $subtotal) {
                throw ValidationException::withMessages([
                    'discount_amount' => 'Diskon tidak valid (tidak boleh melebihi subtotal).',
                ]);
            }

            $total = $subtotal - $discount + $fee;
            $seq = $this->numbers->next('order', $branchId, $now);

            $order = Order::create([
                'branch_id' => $branchId,
                'customer_id' => $customer->id,
                'order_number' => sprintf('LDR-%s-%s-%06d', $branch->code, $now->format('Ymd'), $seq),
                'received_at' => $now,
                'estimated_completion_at' => $now->copy()->addHours($maxHours),
                'status' => OrderStatus::Received,
                'payment_status' => PaymentStatus::Unpaid,
                'subtotal' => $subtotal,
                'discount_amount' => $discount,
                'additional_fee' => $fee,
                'tax_amount' => 0,
                'total_amount' => $total,
                'paid_amount' => 0,
                'notes' => $data['notes'] ?? null,
                'created_by' => $user->id,
            ]);

            foreach ($lines as $l) {
                $item = $order->items()->create([
                    'service_id' => $l['service']->id,
                    // snapshot: perubahan master di kemudian hari tidak mengubah order lama
                    'service_name_snapshot' => $l['service']->name,
                    'unit_snapshot' => $l['service']->unit,
                    'quantity' => $l['qty'],
                    'unit_price' => $l['price'],
                    'subtotal' => $l['subtotal'],
                    'status' => ItemStatus::Received,
                    'item_notes' => $l['notes'],
                ]);

                ItemStatusHistory::create([
                    'order_item_id' => $item->id,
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

            return $order->load('items');
        });
    }

    private function assertQuantity(int $i, Service $service, float $qty): void
    {
        $field = "items.$i.quantity";

        if ($qty <= 0) {
            throw ValidationException::withMessages([$field => 'Jumlah harus lebih dari 0.']);
        }

        if ($qty < (float) $service->minimum_quantity) {
            throw ValidationException::withMessages([
                $field => "Jumlah minimum {$service->name} adalah ".(float) $service->minimum_quantity." {$service->unit}.",
            ]);
        }

        $step = (float) $service->quantity_step;
        if ($step > 0) {
            $units = $qty / $step;
            if (abs($units - round($units)) > 0.0001) {
                throw ValidationException::withMessages([
                    $field => "Jumlah harus kelipatan $step {$service->unit}.",
                ]);
            }
        }
    }
}
