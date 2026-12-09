<?php

namespace Tests\Concerns;

use App\Actions\Orders\CreateOrder;
use App\Models\Branch;
use App\Models\CashSession;
use App\Models\Customer;
use App\Models\Order;
use App\Models\PaymentMethod;
use App\Models\Service;
use App\Models\User;
use App\Services\CashSessionService;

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
        return app(CashSessionService::class)->open($user, $branchId, $opening);
    }
}
