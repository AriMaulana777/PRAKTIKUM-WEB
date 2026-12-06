<?php

namespace App\Actions\Orders;

use App\Enums\ItemStatus;
use App\Enums\OrderStatus;
use App\Models\Order;

class SyncOrderStatus
{
    /** Semua item ready => order ready; ada item bergerak => diproses; selain itu diterima. */
    public function handle(Order $order): Order
    {
        if (in_array($order->status, [OrderStatus::Completed, OrderStatus::Cancelled], true)) {
            return $order;
        }

        $statuses = $order->items()->get()->map(fn ($item) => $item->status);

        if ($statuses->isEmpty()) {
            return $order;
        }

        if ($statuses->every(fn ($s) => $s === ItemStatus::Ready)) {
            $new = OrderStatus::Ready;
        } elseif ($statuses->contains(fn ($s) => $s !== ItemStatus::Received)) {
            $new = OrderStatus::Processing;
        } else {
            $new = OrderStatus::Received;
        }

        if ($order->status !== $new) {
            $order->update(['status' => $new]);
        }

        return $order;
    }
}
