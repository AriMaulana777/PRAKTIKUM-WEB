<?php

namespace App\Livewire\Orders;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Services\BranchContext;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Daftar Order')]
class Index extends Component
{
    use WithPagination;

    protected $paginationTheme = 'bootstrap';

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $status = '';

    #[Url(except: '')]
    public string $payment = '';

    #[Url(except: '')]
    public string $date = '';

    public function boot(): void
    {
        Gate::authorize('orders.view');
    }

    public function updated($name): void
    {
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset(['search', 'status', 'payment', 'date']);
        $this->resetPage();
    }

    public function render(BranchContext $branchContext)
    {
        $q = trim($this->search);
        $status = OrderStatus::tryFrom($this->status);
        $payment = PaymentStatus::tryFrom($this->payment);
        $date = $this->date && strtotime($this->date) ? $this->date : null;

        $orders = Order::with('customer')
            ->where('branch_id', $branchContext->id()) // branch scope: hanya cabang aktif
            ->when($status, fn ($qb) => $qb->where('status', $status->value))
            ->when($payment, fn ($qb) => $qb->where('payment_status', $payment->value))
            ->when($date, fn ($qb) => $qb->whereDate('received_at', $date))
            ->when($q !== '', fn ($qb) => $qb->where(fn ($w) => $w
                ->where('order_number', 'like', "%{$q}%")
                ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', "%{$q}%")->orWhere('phone', 'like', "%{$q}%"))))
            ->latest('received_at')->latest('id')
            ->paginate(15);

        return view('livewire.orders.index', compact('orders'));
    }
}
