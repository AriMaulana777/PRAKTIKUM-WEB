<?php

namespace App\Livewire\Reports;

use App\Services\ReportService;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Laporan')]
class Index extends Component
{
    public function boot(): void
    {
        Gate::authorize('reports.view');
    }

    public function render()
    {
        $types = auth()->user()->can('reports.full')
            ? ReportService::TYPES
            : array_intersect_key(ReportService::TYPES, array_flip(['sales', 'payments']));

        return view('livewire.reports.index', compact('types'));
    }
}
