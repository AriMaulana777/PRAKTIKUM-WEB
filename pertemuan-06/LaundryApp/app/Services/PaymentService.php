<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PaymentService
{
    public function __construct(
        private PaymentNumberGenerator $numberGenerator,
        private CashSessionService $cashSessions,
    ) {}

    /**
     * $data: amount, payment_method_id, reference_number, notes, idempotency_key.
     * Retry dengan idempotency_key yang sama mengembalikan pembayaran lama
     * (wasRecentlyCreated = false) dan tidak membuat pembayaran ganda.
     */
    public function recordPayment(Order $order, array $data, int $userId): Payment
    {
        $user = User::findOrFail($userId);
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
                $paidSoFar = $locked->paidAmount();
                $remaining = $locked->total_amount - $paidSoFar;

                if ($amount <= 0) {
                    throw ValidationException::withMessages(['amount' => 'Nominal harus lebih dari 0.']);
                }
                if ($amount > $remaining) {
                    throw ValidationException::withMessages([
                        'amount' => 'Nominal melebihi sisa tagihan (sisa Rp '.number_format($remaining, 0, ',', '.').').',
                    ]);
                }

                // Hanya tunai yang terkait sesi kas; transfer/QRIS/e-wallet tidak.
                $sessionId = $method->type === 'cash'
                    ? $this->cashSessions->requireOpenSession($user, $locked->branch_id)->id
                    : null;

                $payment = Payment::create([
                    'order_id' => $locked->id,
                    'branch_id' => $locked->branch_id,
                    'payment_method_id' => $method->id,
                    'cash_session_id' => $sessionId,
                    'payment_number' => $this->numberGenerator->generate($locked->branch_id),
                    'amount' => $amount,
                    'paid_at' => now(),
                    'reference_number' => $data['reference_number'] ?? null,
                    'notes' => $data['notes'] ?? null,
                    'status' => Payment::STATUS_SUCCESS,
                    'received_by' => $user->id,
                    'idempotency_key' => $key,
                ]);

                $status = $this->refreshPaymentStatus($locked);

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

    /**
     * Satu-satunya tempat status bayar diubah: dihitung ulang dari pembayaran sukses.
     * paid_amount adalah salinan untuk dashboard dan laporan.
     */
    public function refreshPaymentStatus(Order $order): PaymentStatus
    {
        $paid = $order->paidAmount();
        $status = match (true) {
            $paid <= 0 => PaymentStatus::Unpaid,
            $paid >= $order->total_amount => PaymentStatus::Paid,
            default => PaymentStatus::Partial,
        };

        $order->update(['paid_amount' => $paid, 'payment_status' => $status]);

        return $status;
    }
}
