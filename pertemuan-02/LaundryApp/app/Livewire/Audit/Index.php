<?php

namespace App\Livewire\Audit;

use App\Models\AuditLog;
use App\Models\User;
use App\Services\BranchContext;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Audit Log')]
class Index extends Component
{
    use WithPagination;

    protected $paginationTheme = 'bootstrap';

    #[Url(except: '')]
    public string $action = '';

    #[Url(as: 'user_id', except: '')]
    public $userId = '';

    #[Url(except: '')]
    public string $from = '';

    #[Url(except: '')]
    public string $to = '';

    public function boot(): void
    {
        Gate::authorize('audit.view');
    }

    public function updated($name): void
    {
        $this->resetPage();
    }

    public function render(BranchContext $branchContext)
    {
        $logs = $branchContext->scope(AuditLog::query()) // owner: semua; lainnya: cabangnya saja
            ->with(['user', 'branch'])
            ->when(trim($this->action) !== '', fn ($q) => $q->where('action', 'like', '%'.trim($this->action).'%'))
            ->when((int) $this->userId, fn ($q) => $q->where('user_id', (int) $this->userId))
            ->when($this->from && strtotime($this->from), fn ($q) => $q->whereDate('created_at', '>=', $this->from))
            ->when($this->to && strtotime($this->to), fn ($q) => $q->whereDate('created_at', '<=', $this->to))
            ->latest('id')->paginate(25);

        return view('livewire.audit.index', ['logs' => $logs, 'users' => User::orderBy('name')->get(['id', 'name'])]);
    }
}
