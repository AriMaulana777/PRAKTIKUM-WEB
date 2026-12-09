<?php

namespace App\Actions\Payments;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Branch;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\CashSessionService;
use App\Services\NumberSequenceService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RecordPayment
{
    public function __construct(
        private NumberSequenceService $numbers,
        private CashSessionService $cash,
    ) {}

    /**
     * $data: amount, payment_method_id, reference_number, notes, idempotency_key.
     * Retry dengan idempotency_key yang sama mengembalikan pembayaran lama
     * (wasRecentlyCreated = false) dan tidak membuat pembayaran ganda.
     */
    public function handle(User $user, Order $order, array $data): Payment
    {
        abort_unless($user->hasBranchAccess($order->branch_id), 403);

        $key = (string) $data['idempotency_key'];

        try {
            return DB::transaction(function () use ($user, $order, $data, $key) {
                if ($existing = Payment::where('idempotency_key', $key)->first()) {
                    return $existing;
                }

                $locked = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();

                if ($locked->status === OrderStatus::Cancelled) {
                    throw ValidationException::withMessages(['amount' => 'Order sudah dibatalkan.']);
                }

                $method = PaymentMethod::where('is_active', true)->find($data['payment_method_id']);
                if (!$method) {
                    throw ValidationException::withMessages(['payment_method_id' => 'Metode pembayaran tidak aktif.']);
                }

                $amount = (int) $data['amount'];
                $paidSoFar = (int) Payment::where('order_id', $locked->id)->where('status', 'posted')->sum('amount');
                $remaining = $locked->total_amount - $paidSoFar;

                if ($amount <= 0) {
                    throw ValidationException::withMessages(['amount' => 'Nominal harus lebih dari 0.']);
                }
                if ($amount > $remaining) {
                    throw ValidationException::withMessages([
                        'amount' => 'Nominal melebihi sisa tagihan (sisa Rp '.number_format($remaining, 0, ',', '.').').',
                    ]);
                }

                $session = $this->cash->current($user, $locked->branch_id);
                if ($method->type === 'cash' && !$session) {
                    throw ValidationException::withMessages([
                        'payment_method_id' => 'Pembayaran tunai membutuhkan sesi kas yang terbuka. Buka kas terlebih dahulu.',
                    ]);
                }

                $branch = Branch::findOrFail($locked->branch_id);
                $seq = $this->numbers->next('payment', $locked->branch_id, now());

                $payment = Payment::create([
                    'order_id' => $locked->id,
                    'branch_id' => $locked->branch_id,
                    'payment_method_id' => $method->id,
                    'cash_session_id' => $session?->id,
                    'payment_number' => sprintf('PAY-%s-%s-%06d', $branch->code, now()->format('Ymd'), $seq),
                    'amount' => $amount,
                    'paid_at' => now(),
                    'reference_number' => $data['reference_number'] ?? null,
                    'notes' => $data['notes'] ?? null,
                    'status' => 'posted',
                    'received_by' => $user->id,
                    'idempotency_key' => $key,
                ]);

                $newPaid = $paidSoFar + $amount;
                $status = $newPaid >= $locked->total_amount ? PaymentStatus::Paid : PaymentStatus::Partial;

                $locked->update(['paid_amount' => $newPaid, 'payment_status' => $status]);

                AuditLogger::log('payment.created', $payment, null, [
                    'order' => $locked->order_number,
                    'amount' => $amount,
                    'method' => $method->code,
                    'payment_status' => $status->value,
                ], $locked->branch_id);

                return $payment;
            });
        } catch (UniqueConstraintViolationException $e) {
            // Dua permintaan identik bersamaan: yang kedua kalah balapan pada kunci unik.
            $existing = Payment::where('idempotency_key', $key)->first();

            if ($existing) {
                return $existing;
            }

            throw $e;
        }
    }
}
