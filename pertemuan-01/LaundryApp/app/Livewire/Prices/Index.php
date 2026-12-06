<?php

namespace App\Livewire\Prices;

use App\Models\BranchServicePrice;
use App\Services\AuditLogger;
use App\Services\ReportAccess;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Harga Cabang')]
class Index extends Component
{
    use WithPagination;

    protected $paginationTheme = 'bootstrap';

    #[Url(as: 'branch_id', except: '')]
    public $branchId = '';

    public function boot(): void
    {
        Gate::authorize('master.view');
    }

    public function updatedBranchId(): void
    {
        $this->resetPage();
    }

    public function delete(int $id): void
    {
        Gate::authorize('master.manage');

        $price = BranchServicePrice::findOrFail($id);
        AuditLogger::log('price.deleted', $price, $price->only(['branch_id', 'service_id', 'price', 'effective_from']), null, $price->branch_id);
        $price->delete();

        session()->flash('success', 'Harga cabang dihapus. Layanan kembali memakai harga pusat.');
    }

    public function render()
    {
        $allowed = ReportAccess::allowedBranches(auth()->user());
        $branchId = (int) $this->branchId ?: null;
        abort_if($branchId && !$allowed->contains('id', $branchId), 403);

        $prices = BranchServicePrice::with(['branch', 'service'])
            ->whereIn('branch_id', $branchId ? [$branchId] : $allowed->pluck('id'))
            ->orderBy('branch_id')->orderBy('service_id')->orderByDesc('effective_from')
            ->paginate(20);

        return view('livewire.prices.index', ['prices' => $prices, 'branches' => $allowed]);
    }
}
