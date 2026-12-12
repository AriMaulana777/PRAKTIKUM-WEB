<?php

namespace App\Livewire\Orders;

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
    public string $from = '';

    #[Url(except: '')]
    public string $to = '';

    /** Hanya owner yang boleh memfilter cabang lain (modul 3). */
    #[Url(as: 'branch_id', except: '')]
    public $branchId = '';

    public function boot(): void
    {
        Gate::authorize('orders.view');
    }

    public function updated($name): void
    {
        $this->resetPage();
    }

    public function resetFilters()
    {
        return $this->redirectRoute('orders.index');
    }

    public function render(BranchContext $branchContext)
    {
        $branchId = $branchContext->id();

        $query = Order::with(['customer'])
            ->when($branchId, fn ($q, $id) => $q->where('branch_id', $id));

        // Owner bisa filter cabang; admin/kasir terkunci ke cabang aktif
        if (auth()->user()->isOwner() && $this->branchId) {
            $query = Order::with(['customer'])->where('branch_id', (int) $this->branchId);
        }

        $term = trim($this->search);

        $query->when($term !== '', function ($q) use ($term) {
            $q->where(function ($q2) use ($term) {
                $q2->where('order_number', 'like', "%{$term}%")
                    ->orWhereHas('customer', function ($q3) use ($term) {
                        $q3->where('name', 'like', "%{$term}%")
                            ->orWhere('phone', 'like', "%{$term}%");
                    });
            });
        });

        $query->when($this->status, fn ($q, $s) => $q->where('status', $s));

        if ($this->from && strtotime($this->from)) {
            $query->whereDate('received_at', '>=', $this->from);
        }
        if ($this->to && strtotime($this->to)) {
            $query->whereDate('received_at', '<=', $this->to);
        }

        return view('livewire.orders.index', [
            'orders' => $query->orderByDesc('received_at')->paginate(20),
            'statusLabels' => Order::statusLabels(),
            'hasFilter' => $term !== '' || $this->status || $this->from || $this->to,
        ]);
    }
}
