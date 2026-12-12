<?php

namespace App\Actions\Orders;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CancelOrder
{
    public function handle(User $user, Order $order, string $reason): Order
    {
        return DB::transaction(function () use ($user, $order, $reason) {
            $locked = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();

            abort_unless($user->hasBranchAccess($locked->branch_id), 403);

            if (in_array($locked->status, [OrderStatus::Completed, OrderStatus::Cancelled], true)) {
                throw ValidationException::withMessages([
                    'reason' => 'Order dengan status '.$locked->status->label().' tidak dapat dibatalkan.',
                ]);
            }

            // Refund termasuk pengembangan lanjutan; order yang sudah dibayar tidak dibatalkan diam-diam.
            if ($locked->paid_amount > 0) {
                throw ValidationException::withMessages([
                    'reason' => 'Order sudah memiliki pembayaran. Pembatalan memerlukan refund/koreksi (di luar MVP).',
                ]);
            }

            $old = ['status' => $locked->status->value];

            $locked->update([
                'status' => OrderStatus::Cancelled,
                'cancelled_at' => now(),
                'cancel_reason' => $reason,
            ]);

            AuditLogger::log('order.cancelled', $locked, $old, [
                'status' => OrderStatus::Cancelled->value,
                'reason' => $reason,
            ]);

            return $locked;
        });
    }
}
