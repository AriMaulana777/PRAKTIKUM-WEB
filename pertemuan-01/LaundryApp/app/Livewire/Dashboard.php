<?php

namespace App\Livewire;

use App\Models\Branch;
use App\Models\Order;
use App\Models\Payment;
use App\Services\BranchContext;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Dashboard')]
class Dashboard extends Component
{
    public function render(BranchContext $branchContext)
    {
        $user = auth()->user();
        $branchId = $branchContext->id();
        $today = today()->toDateString();

        $live = fn () => Order::where('branch_id', $branchId)->where('status', '!=', 'cancelled');

        $stats = [
            'orders_today' => $live()->whereDate('received_at', $today)->count(),
            'in_process' => Order::where('branch_id', $branchId)->whereIn('status', ['received', 'processing'])->count(),
            'ready' => Order::where('branch_id', $branchId)->where('status', 'ready')->count(),
            'revenue_today' => (int) $live()->whereDate('received_at', $today)->sum('total_amount'),
            'cash_today' => (int) Payment::where('branch_id', $branchId)->where('status', 'posted')->whereDate('paid_at', $today)->sum('amount'),
            'unpaid_count' => $live()->whereColumn('total_amount', '>', 'paid_amount')->count(),
            'unpaid_sum' => (int) $live()->whereColumn('total_amount', '>', 'paid_amount')->sum(DB::raw('total_amount - paid_amount')),
        ];

        return view('livewire.dashboard', [
            'activeBranch' => $branchContext->branch(),
            'user' => $user,
            'stats' => $stats,
            'owner' => $user->isOwner() ? $this->ownerStats($today) : null,
        ]);
    }

    /** Konsolidasi semua cabang (hanya owner). */
    private function ownerStats(string $today): array
    {
        $rows = [];
        foreach (Branch::where('is_active', true)->orderBy('name')->get() as $b) {
            $orders = Order::where('branch_id', $b->id)->where('status', '!=', 'cancelled');

            $rows[] = [
                'name' => $b->name,
                'orders_today' => (clone $orders)->whereDate('received_at', $today)->count(),
                'revenue_today' => (int) (clone $orders)->whereDate('received_at', $today)->sum('total_amount'),
                'cash_today' => (int) Payment::where('branch_id', $b->id)->where('status', 'posted')->whereDate('paid_at', $today)->sum('amount'),
                'unpaid_count' => (clone $orders)->whereColumn('total_amount', '>', 'paid_amount')->count(),
                'unpaid_sum' => (int) (clone $orders)->whereColumn('total_amount', '>', 'paid_amount')->sum(DB::raw('total_amount - paid_amount')),
            ];
        }

        $trend = Order::where('status', '!=', 'cancelled')
            ->whereDate('received_at', '>=', today()->subDays(6)->toDateString())
            ->selectRaw('DATE(received_at) as d, SUM(total_amount) as t')
            ->groupByRaw('DATE(received_at)')->pluck('t', 'd');

        $days = [];
        for ($i = 6; $i >= 0; $i--) {
            $d = today()->subDays($i);
            $days[] = ['label' => $d->format('d/m'), 'value' => (int) ($trend[$d->toDateString()] ?? 0)];
        }

        return ['rows' => $rows, 'days' => $days];
    }
}
