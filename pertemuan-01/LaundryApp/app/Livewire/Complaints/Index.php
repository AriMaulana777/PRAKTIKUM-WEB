<?php

namespace App\Livewire\Complaints;

use App\Models\Complaint;
use App\Services\BranchContext;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Komplain')]
class Index extends Component
{
    use WithPagination;

    protected $paginationTheme = 'bootstrap';

    #[Url(except: '')]
    public string $status = '';

    public function boot(): void
    {
        Gate::authorize('complaints.view');
    }

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    public function render(BranchContext $branchContext)
    {
        $complaints = Complaint::with(['order', 'creator'])
            ->where('branch_id', $branchContext->id())
            ->when(array_key_exists($this->status, Complaint::STATUSES), fn ($q) => $q->where('status', $this->status))
            ->latest('id')->paginate(15);

        return view('livewire.complaints.index', compact('complaints'));
    }
}
