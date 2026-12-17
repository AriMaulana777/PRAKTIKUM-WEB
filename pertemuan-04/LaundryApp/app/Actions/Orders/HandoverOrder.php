<?php

namespace App\Actions\Orders;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class HandoverOrder
{
    /**
     * Serah terima cucian (Pertemuan 4): order harus Siap Diambil.
     * Verifikasi pembayaran (Pertemuan 5): harus lunas, atau disetujui sebagai piutang.
     */
    public function handle(User $user, Order $order, bool $asReceivable = false): Order
    {
        return DB::transaction(function () use ($user, $order, $asReceivable) {
            $locked = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();

            abort_unless($user->hasBranchAccess($locked->branch_id), 403);

            if ($locked->status !== OrderStatus::Ready) {
                throw ValidationException::withMessages([
                    'handover' => 'Hanya order berstatus Siap Diambil yang dapat diserahkan.',
                ]);
            }

            if ($locked->payment_status !== PaymentStatus::Paid) {
                if (!$asReceivable) {
                    throw ValidationException::withMessages([
                        'handover' => 'Order belum lunas. Lunasi terlebih dahulu atau serahkan sebagai piutang (butuh persetujuan).',
                    ]);
                }

                abort_unless($user->can('orders.handover_unpaid'), 403, 'Anda tidak berhak menyerahkan order sebagai piutang.');
            }

            $locked->update([
                'status' => OrderStatus::Completed,
                'completed_at' => now(),
                'picked_up_at' => now(),
            ]);

            AuditLogger::log('order.handover', $locked, ['status' => OrderStatus::Ready->value], [
                'status' => OrderStatus::Completed->value,
                'payment_status' => $locked->payment_status->value,
                'as_receivable' => $asReceivable,
            ]);

            return $locked;
        });
    }
}
