<?php

namespace App\Livewire\Payments;

use App\Models\Payment;
use App\Services\BranchContext;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Pembayaran')]
class Index extends Component
{
    use WithPagination;

    protected $paginationTheme = 'bootstrap';

    #[Url(except: '')]
    public string $date = '';

    public function boot(): void
    {
        Gate::authorize('payments.view');
    }

    public function updatedDate(): void
    {
        $this->resetPage();
    }

    public function render(BranchContext $branchContext)
    {
        $branchId = $branchContext->id();
        $date = $this->date && strtotime($this->date) ? $this->date : null;

        $payments = Payment::with(['order', 'method', 'receiver'])
            ->where('branch_id', $branchId)
            ->when($date, fn ($q) => $q->whereDate('paid_at', $date))
            ->latest('paid_at')->latest('id')->paginate(20);

        $total = (int) Payment::where('branch_id', $branchId)->where('status', 'posted')
            ->when($date, fn ($q) => $q->whereDate('paid_at', $date))->sum('amount');

        return view('livewire.payments.index', compact('payments', 'total'));
    }
}
