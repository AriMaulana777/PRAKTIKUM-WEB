<?php

namespace App\Livewire\Customers;

use App\Models\Customer;
use App\Models\Order;
use App\Services\BranchContext;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Pelanggan')]
class Show extends Component
{
    #[Locked]
    public int $customerId;

    public function boot(): void
    {
        Gate::authorize('customers.view');
    }

    public function mount(Customer $customer): void
    {
        $this->customerId = $customer->id;
    }

    public function render(BranchContext $branchContext)
    {
        // Riwayat hanya dari cabang yang boleh diakses user (branch scope).
        $orders = $branchContext->scope(Order::query()->where('customer_id', $this->customerId))
            ->with('branch')->latest('received_at')->limit(20)->get();

        return view('livewire.customers.show', ['customer' => Customer::findOrFail($this->customerId), 'orders' => $orders]);
    }
}
