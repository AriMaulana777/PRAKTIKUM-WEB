<?php

namespace App\Services;

use App\Models\Order;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Semua query laporan menerima $branchIds yang SUDAH divalidasi oleh pemanggil
 * (lihat ReportController::resolveBranchIds) sehingga branch scope selalu terpasang.
 */
class ReportService
{
    public const TYPES = [
        'sales' => 'Penjualan (harian/mingguan/bulanan)',
        'services' => 'Penjualan per Layanan',
        'branches' => 'Penjualan per Cabang',
        'payments' => 'Pembayaran per Metode',
        'receivables' => 'Piutang (Order Belum Lunas)',
    ];

    public function build(string $type, array $branchIds, string $from, string $to, string $group = 'day'): array
    {
        return match ($type) {
            'sales' => $this->sales($branchIds, $from, $to, $group),
            'services' => $this->services($branchIds, $from, $to),
            'branches' => $this->branches($branchIds, $from, $to),
            'payments' => $this->payments($branchIds, $from, $to),
            'receivables' => $this->receivables($branchIds),
            default => abort(404),
        };
    }

    private function sales(array $branchIds, string $from, string $to, string $group): array
    {
        $daily = Order::query()
            ->whereIn('branch_id', $branchIds)
            ->where('status', '!=', 'cancelled')
            ->whereDate('received_at', '>=', $from)
            ->whereDate('received_at', '<=', $to)
            ->selectRaw('DATE(received_at) as d, COUNT(*) as c, SUM(total_amount) as t, SUM(discount_amount) as disc')
            ->groupByRaw('DATE(received_at)')
            ->orderByRaw('DATE(received_at)')
            ->get();

        $buckets = [];
        foreach ($daily as $r) {
            $date = Carbon::parse($r->d);
            [$key, $label] = match ($group) {
                'week' => [$date->copy()->startOfWeek()->format('Y-m-d'), 'Minggu '.$date->copy()->startOfWeek()->format('d/m/Y')],
                'month' => [$date->format('Y-m'), $date->translatedFormat('F Y')],
                default => [$date->format('Y-m-d'), $date->format('d/m/Y')],
            };
            $buckets[$key] ??= ['label' => $label, 'c' => 0, 't' => 0, 'disc' => 0];
            $buckets[$key]['c'] += (int) $r->c;
            $buckets[$key]['t'] += (int) $r->t;
            $buckets[$key]['disc'] += (int) $r->disc;
        }
        ksort($buckets);

        $rows = array_map(fn ($b) => [
            $b['label'], $b['c'], $b['t'], $b['disc'], $b['c'] ? intdiv($b['t'], $b['c']) : 0,
        ], array_values($buckets));

        $orders = array_sum(array_column($rows, 1));
        $revenue = array_sum(array_column($rows, 2));

        return [
            'title' => 'Laporan Penjualan ('.['day' => 'Harian', 'week' => 'Mingguan', 'month' => 'Bulanan'][$group] .')',
            'headers' => [['Periode', 'text'], ['Jumlah Order', 'number'], ['Omzet (nilai order)', 'money'], ['Diskon', 'money'], ['Rata-rata/Order', 'money']],
            'rows' => $rows,
            'totals' => ['Total', $orders, $revenue, array_sum(array_column($rows, 3)), $orders ? intdiv($revenue, $orders) : 0],
        ];
    }

    private function services(array $branchIds, string $from, string $to): array
    {
        $data = DB::table('order_items as oi')
            ->join('orders as o', 'o.id', '=', 'oi.order_id')
            ->whereIn('o.branch_id', $branchIds)
            ->where('o.status', '!=', 'cancelled')
            ->whereDate('o.received_at', '>=', $from)
            ->whereDate('o.received_at', '<=', $to)
            ->selectRaw('oi.service_name_snapshot as name, oi.unit_snapshot as unit, COUNT(*) as items, SUM(oi.quantity) as qty, SUM(oi.subtotal) as revenue')
            ->groupBy('oi.service_name_snapshot', 'oi.unit_snapshot')
            ->orderByDesc('revenue')
            ->get();

        $rows = $data->map(fn ($r) => [$r->name, $r->unit, (int) $r->items, (float) $r->qty, (int) $r->revenue])->all();

        return [
            'title' => 'Laporan Penjualan per Layanan',
            'headers' => [['Layanan', 'text'], ['Satuan', 'text'], ['Jumlah Item', 'number'], ['Total Kuantitas', 'qty'], ['Omzet', 'money']],
            'rows' => $rows,
            'totals' => ['Total', null, array_sum(array_column($rows, 2)), null, array_sum(array_column($rows, 4))],
        ];
    }

    private function branches(array $branchIds, string $from, string $to): array
    {
        $sales = DB::table('orders')
            ->whereIn('branch_id', $branchIds)
            ->where('status', '!=', 'cancelled')
            ->whereDate('received_at', '>=', $from)
            ->whereDate('received_at', '<=', $to)
            ->selectRaw('branch_id, COUNT(*) as c, SUM(total_amount) as t, SUM(discount_amount) as disc')
            ->groupBy('branch_id')->get()->keyBy('branch_id');

        $cash = DB::table('payments')
            ->whereIn('branch_id', $branchIds)->where('status', 'posted')
            ->whereDate('paid_at', '>=', $from)->whereDate('paid_at', '<=', $to)
            ->selectRaw('branch_id, SUM(amount) as t')->groupBy('branch_id')->get()->keyBy('branch_id');

        $outstanding = DB::table('orders')
            ->whereIn('branch_id', $branchIds)->where('status', '!=', 'cancelled')
            ->whereColumn('total_amount', '>', 'paid_amount')
            ->selectRaw('branch_id, SUM(total_amount - paid_amount) as t')->groupBy('branch_id')->get()->keyBy('branch_id');

        $rows = [];
        foreach (DB::table('branches')->whereIn('id', $branchIds)->orderBy('name')->get() as $b) {
            $rows[] = [
                $b->name,
                (int) ($sales[$b->id]->c ?? 0),
                (int) ($sales[$b->id]->t ?? 0),
                (int) ($sales[$b->id]->disc ?? 0),
                (int) ($cash[$b->id]->t ?? 0),
                (int) ($outstanding[$b->id]->t ?? 0),
            ];
        }

        return [
            'title' => 'Laporan Penjualan per Cabang',
            'headers' => [['Cabang', 'text'], ['Jumlah Order', 'number'], ['Omzet (nilai order)', 'money'], ['Diskon', 'money'], ['Kas Diterima', 'money'], ['Piutang Berjalan', 'money']],
            'rows' => $rows,
            'totals' => ['Total', array_sum(array_column($rows, 1)), array_sum(array_column($rows, 2)), array_sum(array_column($rows, 3)), array_sum(array_column($rows, 4)), array_sum(array_column($rows, 5))],
        ];
    }

    private function payments(array $branchIds, string $from, string $to): array
    {
        $data = DB::table('payments as p')
            ->join('payment_methods as m', 'm.id', '=', 'p.payment_method_id')
            ->whereIn('p.branch_id', $branchIds)
            ->where('p.status', 'posted')
            ->whereDate('p.paid_at', '>=', $from)
            ->whereDate('p.paid_at', '<=', $to)
            ->selectRaw('m.name as name, COUNT(*) as c, SUM(p.amount) as t')
            ->groupBy('m.id', 'm.name')
            ->orderByDesc('t')
            ->get();

        $rows = $data->map(fn ($r) => [$r->name, (int) $r->c, (int) $r->t])->all();

        return [
            'title' => 'Laporan Pembayaran per Metode',
            'headers' => [['Metode Pembayaran', 'text'], ['Jumlah Transaksi', 'number'], ['Total Diterima', 'money']],
            'rows' => $rows,
            'totals' => ['Total', array_sum(array_column($rows, 1)), array_sum(array_column($rows, 2))],
        ];
    }

    private function receivables(array $branchIds): array
    {
        $orders = Order::with(['customer', 'branch'])
            ->whereIn('branch_id', $branchIds)
            ->where('status', '!=', 'cancelled')
            ->whereColumn('total_amount', '>', 'paid_amount')
            ->orderBy('received_at')
            ->get();

        $rows = $orders->map(fn (Order $o) => [
            $o->order_number,
            $o->customer->name,
            $o->branch->name,
            $o->received_at->format('d/m/Y'),
            $o->total_amount,
            $o->paid_amount,
            $o->total_amount - $o->paid_amount,
            (int) $o->received_at->diffInDays(now()),
        ])->all();

        return [
            'title' => 'Laporan Piutang Sederhana (Order Belum Lunas)',
            'headers' => [['Nota', 'text'], ['Pelanggan', 'text'], ['Cabang', 'text'], ['Tanggal', 'text'], ['Total', 'money'], ['Dibayar', 'money'], ['Sisa', 'money'], ['Umur (hari)', 'number']],
            'rows' => $rows,
            'totals' => ['Total', null, null, null, array_sum(array_column($rows, 4)), array_sum(array_column($rows, 5)), array_sum(array_column($rows, 6)), null],
        ];
    }
}
