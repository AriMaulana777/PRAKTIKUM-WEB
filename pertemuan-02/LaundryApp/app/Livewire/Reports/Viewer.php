<?php

namespace App\Livewire\Reports;

use App\Services\ReportAccess;
use App\Services\ReportService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Title('Laporan')]
class Viewer extends Component
{
    #[Locked]
    public string $type = '';

    #[Url(except: '')]
    public string $from = '';

    #[Url(except: '')]
    public string $to = '';

    #[Url(except: 'day')]
    public string $group = 'day';

    #[Url(as: 'branch_id', except: '')]
    public $branchId = '';

    public function mount(string $type): void
    {
        abort_unless(array_key_exists($type, ReportService::TYPES), 404);
        $this->type = $type;

        if ($this->from === '') {
            $this->from = now()->startOfMonth()->toDateString();
        }
        if ($this->to === '') {
            $this->to = today()->toDateString();
        }
    }

    public function boot(): void
    {
        Gate::authorize('reports.view');
    }

    public function render(ReportService $reports)
    {
        $user = auth()->user();
        abort_unless(ReportAccess::canView($user, $this->type), 403);

        $full = $user->can('reports.full');
        $group = $full && in_array($this->group, ['day', 'week', 'month'], true) ? $this->group : 'day';
        $branchIds = ReportAccess::resolveBranchIds($user, ((int) $this->branchId) ?: null);

        $report = null;
        try {
            [$from, $to] = ReportAccess::range($user, $this->from, $this->to);
            $report = $reports->build($this->type, $branchIds, $from->toDateString(), $to->toDateString(), $group);
        } catch (ValidationException $e) {
            foreach ($e->errors() as $key => $messages) {
                $this->addError($key, $messages[0]);
            }
        }

        return view('livewire.reports.viewer', [
            'report' => $report,
            'full' => $full,
            'branches' => ReportAccess::allowedBranches($user),
            'exportUrl' => route('reports.export', array_filter([
                'type' => $this->type, 'from' => $this->from, 'to' => $this->to,
                'group' => $group, 'branch_id' => $this->branchId ?: null,
            ])),
        ]);
    }
}
