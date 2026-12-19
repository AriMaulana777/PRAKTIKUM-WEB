<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ParsesDateRange;
use App\Services\BranchContext;
use App\Services\DashboardService;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    use ParsesDateRange;

    public function __construct(
        private BranchContext $branchContext,
        private DashboardService $dashboardService,
    ) {}

    public function index(Request $request)
    {
        $user = $request->user();

        // Owner: konsolidasi semua cabang pada rentang tanggal (default bulan berjalan).
        if ($user->isOwner()) {
            [$from, $to] = $this->parseRange($request);

            return view('dashboard.owner', $this->dashboardService->ownerSummary($from, $to) + compact('from', 'to'));
        }

        // Role lain: operasional hari ini, terkunci pada cabang aktif.
        $branchId = $this->branchContext->id();
        abort_unless($branchId, 400, 'Cabang aktif tidak ditemukan.');

        return view('dashboard.branch', $this->dashboardService->branchSummary($branchId, $user->id) + [
            'activeBranch' => $this->branchContext->branch(),
        ]);
    }
}
