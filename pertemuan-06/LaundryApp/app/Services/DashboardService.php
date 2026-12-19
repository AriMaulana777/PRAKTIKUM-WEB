<?php

namespace App\Services;

use App\Models\CashSession;
use App\Models\Order;
use App\Models\Payment;
use Carbon\CarbonInterface;

/**
 * Angka dashboard (Pertemuan 6). Definisi omzet sama dengan ReportService:
 * akrual = SUM(orders.total_amount) berdasarkan received_at, status bukan cancelled.
 */
class DashboardService
{
    /** Ringkasan operasional hari ini untuk dashboard cabang. */
    public function branchSummary(int $branchId, ?int $cashierId = null): array
    {
        $cashierId ??= auth()->id();
        $startOfToday = now()->startOfDay();

        $today = Order::where('branch_id', $branchId)
            ->where('received_at', '>=', $startOfToday)
            ->whereNotIn('status', [Order::STATUS_CANCELLED])
            ->selectRaw('COUNT(*) as order_count, COALESCE(SUM(total_amount),0) as revenue')
            ->first();

        $ordersToday = (int) $today->order_count;
        $revenueToday = (int) $today->revenue;

        $inProcess = Order::where('branch_id', $branchId)
            ->whereIn('status', [Order::STATUS_RECEIVED, Order::STATUS_IN_PROCESS])
            ->count();

        $ready = Order::where('branch_id', $branchId)
            ->where('status', Order::STATUS_READY)
            ->count();

        $unpaidCount = Order::where('branch_id', $branchId)
            ->whereNotIn('status', [Order::STATUS_CANCELLED, Order::STATUS_COMPLETED])
            ->where('payment_status', '!=', Order::PAYMENT_PAID)
            ->count();

        $recentOrders = Order::with('customer')
            ->where('branch_id', $branchId)
            ->orderByDesc('received_at')
            ->limit(5)
            ->get();

        $productionQueue = Order::with('customer')
            ->where('branch_id', $branchId)
            ->whereIn('status', [Order::STATUS_RECEIVED, Order::STATUS_IN_PROCESS])
            ->orderBy('estimated_completion_at')
            ->limit(5)
            ->get();

        $cashSession = $cashierId
            ? CashSession::where('branch_id', $branchId)
                ->where('cashier_id', $cashierId)
                ->where('status', 'open')
                ->first()
            : null;

        return compact(
            'ordersToday', 'revenueToday', 'inProcess', 'ready',
            'unpaidCount', 'recentOrders', 'productionQueue', 'cashSession'
        );
    }

    /** Ringkasan konsolidasi semua cabang untuk owner pada rentang tanggal tertentu. */
    public function ownerSummary(CarbonInterface $from, CarbonInterface $to): array
    {
        $start = $from->copy()->startOfDay();
        $end = $to->copy()->endOfDay();

        $totals = Order::whereBetween('received_at', [$start, $end])
            ->whereNotIn('status', [Order::STATUS_CANCELLED])
            ->selectRaw('COUNT(*) as order_count')
            ->selectRaw('COALESCE(SUM(total_amount),0) as revenue')
            ->selectRaw('COALESCE(AVG(total_amount),0) as avg_order')
            ->first();

        $unpaidCount = Order::whereBetween('received_at', [$start, $end])
            ->whereNotIn('status', [Order::STATUS_CANCELLED, Order::STATUS_COMPLETED])
            ->where('payment_status', '!=', Order::PAYMENT_PAID)
            ->count();

        $byBranch = Order::query()
            ->join('branches', 'branches.id', '=', 'orders.branch_id')
            ->whereBetween('orders.received_at', [$start, $end])
            ->whereNotIn('orders.status', [Order::STATUS_CANCELLED])
            ->groupBy('branches.id', 'branches.name', 'branches.code')
            ->selectRaw('branches.id as branch_id')
            ->selectRaw('branches.name as branch_name')
            ->selectRaw('branches.code as branch_code')
            ->selectRaw('COUNT(orders.id) as order_count')
            ->selectRaw('COALESCE(SUM(orders.total_amount),0) as revenue')
            ->selectRaw('COALESCE(AVG(orders.total_amount),0) as avg_order')
            ->orderByDesc('revenue')
            ->get();

        $dailyTrend = Order::whereBetween('received_at', [$start, $end])
            ->whereNotIn('status', [Order::STATUS_CANCELLED])
            ->selectRaw('DATE(received_at) as d')
            ->selectRaw('COUNT(*) as order_count')
            ->selectRaw('COALESCE(SUM(total_amount),0) as revenue')
            ->groupBy('d')
            ->orderBy('d')
            ->get();

        $maxRevenue = (float) $dailyTrend->max('revenue');
        $dailyTrend->each(function ($row) use ($maxRevenue) {
            $row->pct = $maxRevenue > 0 ? round($row->revenue / $maxRevenue * 100, 1) : 0;
        });

        $byStatus = Order::whereBetween('received_at', [$start, $end])
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $byPaymentMethod = Payment::query()
            ->join('payment_methods', 'payment_methods.id', '=', 'payments.payment_method_id')
            ->where('payments.status', Payment::STATUS_SUCCESS)
            ->whereBetween('payments.paid_at', [$start, $end])
            ->groupBy('payment_methods.name', 'payment_methods.type')
            ->selectRaw('payment_methods.name as method_name')
            ->selectRaw('payment_methods.type as method_type')
            ->selectRaw('COUNT(*) as payment_count')
            ->selectRaw('COALESCE(SUM(payments.amount),0) as total')
            ->orderByDesc('total')
            ->get();

        return compact('totals', 'unpaidCount', 'byBranch', 'dailyTrend', 'byStatus', 'byPaymentMethod');
    }
}
