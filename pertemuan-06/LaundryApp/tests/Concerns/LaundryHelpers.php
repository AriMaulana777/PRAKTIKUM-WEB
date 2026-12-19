<?php

namespace Tests\Concerns;

use App\Actions\Orders\CreateOrder;
use App\Models\Branch;
use App\Models\CashSession;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PaymentMethod;
use App\Models\Service;
use App\Models\User;
use App\Services\CashSessionService;
use App\Services\ItemStatusService;

trait LaundryHelpers
{
    protected function seedLaundry(): void
    {
        $this->withoutVite();
        $this->seed();
    }

    protected function userBy(string $email): User
    {
        return User::where('email', $email)->firstOrFail();
    }

    protected function branchBy(string $code): Branch
    {
        return Branch::where('code', $code)->firstOrFail();
    }

    protected function serviceId(string $code): int
    {
        return Service::where('code', $code)->value('id');
    }

    protected function methodId(string $code = 'CASH'): int
    {
        return PaymentMethod::where('code', $code)->value('id');
    }

    /** Order contoh: 3 kg Cuci Setrika Kiloan (+ opsional item lain) pada cabang milik user. */
    protected function makeOrder(string $email = 'kasir.bjm@laundry.test', ?array $items = null, array $extra = []): Order
    {
        $user = $this->userBy($email);
        $this->actingAs($user);

        $branch = $user->isOwner() ? $this->branchBy('BJM') : $user->branches()->first();

        $items ??= [['service_id' => $this->serviceId('KIL-CS'), 'quantity' => 3]];

        return app(CreateOrder::class)->handle($user, [
            'branch_id' => $branch->id,
            'customer_id' => Customer::first()->id,
            'items' => $items,
        ] + $extra);
    }

    protected function openCash(User $user, int $branchId, int $opening = 100000): CashSession
    {
        return app(CashSessionService::class)->openSession($user, $branchId, $opening);
    }

    /** Majukan satu item (satu tahap per langkah, sesuai production_stages) sampai tahap $target. */
    protected function advanceItemTo(OrderItem $item, string $target, ?User $by = null): OrderItem
    {
        $service = app(ItemStatusService::class);
        $by ??= $this->userBy('operator.bjm@laundry.test');
        $item = $item->fresh();

        while ($item->status !== $target) {
            $next = $service->nextStage($item);
            $this->assertNotNull($next, "Tahap {$target} tidak ada pada alur item {$item->id}.");
            $service->transition($item, $next, null, $by->id);
            $item = $item->fresh();
        }

        return $item;
    }

    /** Bawa semua item sebuah order sampai ready (order otomatis menjadi ready). */
    protected function bringOrderToReady(Order $order, ?User $by = null): Order
    {
        foreach ($order->items as $item) {
            $this->advanceItemTo($item, OrderItem::STATUS_READY, $by);
        }

        return $order->fresh();
    }
}
