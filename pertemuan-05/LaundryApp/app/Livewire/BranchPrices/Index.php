<?php

namespace App\Livewire\BranchPrices;

use App\Livewire\Concerns\Notifies;
use App\Models\Branch;
use App\Models\BranchServicePrice;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Harga Cabang')]
class Index extends Component
{
    use Notifies, WithPagination;

    protected $paginationTheme = 'bootstrap';

    /** Default: cabang aktif di session (sesuai modul). */
    #[Url(as: 'branch_id', except: '')]
    public $branchId = '';

    public function boot(): void
    {
        Gate::authorize('master.manage');
    }

    public function mount(): void
    {
        if (!$this->branchId) {
            $this->branchId = app(\App\Services\BranchContext::class)->id();
        }
    }

    public function updatedBranchId(): void
    {
        $this->resetPage();
    }

    public function delete(int $id): void
    {
        $price = BranchServicePrice::findOrFail($id);

        AuditLogger::log('price.deleted', $price, $price->only(['branch_id', 'service_id', 'price', 'effective_from']), null, $price->branch_id);
        $price->delete();

        $this->notify('success', 'Harga cabang dihapus. Harga pusat akan dipakai.');
    }

    public function render()
    {
        $prices = BranchServicePrice::with(['branch', 'service'])
            ->when($this->branchId, fn ($q, $id) => $q->where('branch_id', $id))
            ->orderByDesc('effective_from')
            ->paginate(20);

        return view('livewire.branch-prices.index', [
            'prices' => $prices,
            'branches' => Branch::orderBy('name')->get(),
        ]);
    }
}
