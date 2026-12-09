<?php

namespace App\Policies;

use App\Models\Order;
use App\Models\User;

class OrderPolicy
{
    private function can(User $user, string $permission, Order $order): bool
    {
        return $user->hasPermission($permission) && $user->hasBranchAccess($order->branch_id);
    }

    public function view(User $user, Order $order): bool
    {
        return $this->can($user, 'orders.view', $order);
    }

    public function cancel(User $user, Order $order): bool
    {
        return $this->can($user, 'orders.cancel', $order);
    }

    public function handover(User $user, Order $order): bool
    {
        return $this->can($user, 'orders.handover', $order);
    }

    public function pay(User $user, Order $order): bool
    {
        return $this->can($user, 'payments.create', $order);
    }

    public function updateProduction(User $user, Order $order): bool
    {
        return $this->can($user, 'production.update', $order);
    }
}
