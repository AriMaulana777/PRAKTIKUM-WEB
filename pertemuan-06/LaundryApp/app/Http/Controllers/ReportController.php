<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ParsesDateRange;
use App\Models\Branch;
use App\Services\BranchContext;
use App\Services\ReportService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class ReportController extends Controller
{
    use ParsesDateRange;

    /** Slug laporan → judul (dipakai halaman indeks dan nama berkas CSV). */
    public const TYPES = [
        'sales' => 'Penjualan per Periode',
        'by-service' => 'Penjualan per Layanan',
        'by-payment-method' => 'Penerimaan per Metode Bayar',
        'by-branch' => 'Penjualan per Cabang',
        'receivables' => 'Piutang',
    ];

    public function __construct(
        private BranchContext $branchContext,
        private ReportService $reportService,
    ) {}

    public function index()
    {
        return view('reports.index');
    }

    public function sales(Request $request)
    {
        [$from, $to] = $this->parseRange($request);
        $branchId = $this->resolveBranchId($request);
        $group = $this->resolveGroup($request);

        $rows = $this->reportService->salesByPeriod($branchId, $from, $to, $group);

        return view('reports.sales', $this->baseViewData($from, $to, $branchId) + [
            'rows' => $rows,
            'group' => $group,
            'summary' => [
                'orders' => (int) $rows->sum('order_count'),
                'revenue' => (int) $rows->sum('revenue'),
                'paid' => (int) $rows->sum('paid_revenue'),
            ],
        ]);
    }

    public function byService(Request $request)
    {
        [$from, $to] = $this->parseRange($request);
        $branchId = $this->resolveBranchId($request);

        $rows = $this->reportService->byService($branchId, $from, $to);

        return view('reports.by-service', $this->baseViewData($from, $to, $branchId) + [
            'rows' => $rows,
            'summary' => [
                'qty_per_unit' => $rows->groupBy('unit')->map(fn ($g) => $g->sum('total_qty')),
                'revenue' => (int) $rows->sum('total_revenue'),
            ],
        ]);
    }

    public function byPaymentMethod(Request $request)
    {
        [$from, $to] = $this->parseRange($request);
        $branchId = $this->resolveBranchId($request);

        $rows = $this->reportService->byPaymentMethod($branchId, $from, $to);

        return view('reports.by-payment-method', $this->baseViewData($from, $to, $branchId) + [
            'rows' => $rows,
            'total' => (int) $rows->sum('total'),
        ]);
    }

    public function byBranch(Request $request)
    {
        $this->authorizeOwnerOnly();

        [$from, $to] = $this->parseRange($request);
        $rows = $this->reportService->byBranch($from, $to);

        return view('reports.by-branch', [
            'rows' => $rows,
            'from' => $from,
            'to' => $to,
            'totalRevenue' => (int) $rows->sum('revenue'),
            'totalOrders' => (int) $rows->sum('order_count'),
        ]);
    }

    public function receivables(Request $request)
    {
        $branchId = $this->resolveBranchId($request);
        $rows = $this->reportService->receivables($branchId);

        return view('reports.receivables', $this->baseViewData(now()->startOfMonth(), now()->endOfDay(), $branchId) + [
            'rows' => $rows,
            'totalRemaining' => (int) $rows->sum('balance_due'),
        ]);
    }

    /**
     * Ekspor CSV. Aturan cabang & rentang tanggal sama persis dengan halaman laporan.
     * Nilai teks yang diawali = + - @ diberi awalan ' agar tidak dieksekusi sebagai rumus Excel.
     */
    public function export(Request $request, string $type)
    {
        abort_unless(array_key_exists($type, self::TYPES), 404);

        [$from, $to] = $this->parseRange($request);
        [$headers, $rows, $totals] = $this->csvTable($request, $type, $from, $to);

        $safe = fn ($v) => is_string($v) && preg_match('/^[=+\-@\t\r]/', $v) ? "'".$v : $v;

        return response()->streamDownload(function () use ($headers, $rows, $totals, $safe) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM agar Excel membaca UTF-8

            fputcsv($out, $headers, ',', '"', '\\');
            foreach ($rows as $row) {
                fputcsv($out, array_map($safe, $row), ',', '"', '\\');
            }
            if ($rows && $totals) {
                fputcsv($out, $totals, ',', '"', '\\');
            }
            fclose($out);
        }, "laporan-{$type}-{$from->format('Ymd')}-{$to->format('Ymd')}.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** @return array{0: array, 1: array, 2: array} [header, baris, total] */
    private function csvTable(Request $request, string $type, Carbon $from, Carbon $to): array
    {
        if ($type === 'by-branch') {
            $this->authorizeOwnerOnly();
            $data = $this->reportService->byBranch($from, $to);

            return [
                ['Cabang', 'Kode', 'Jumlah Order', 'Omzet', 'Rata-rata/Order'],
                $data->map(fn ($r) => [$r->branch_name, $r->branch_code, (int) $r->order_count, (int) $r->revenue, (int) round($r->avg_order)])->all(),
                ['Total', '', (int) $data->sum('order_count'), (int) $data->sum('revenue'), ''],
            ];
        }

        $branchId = $this->resolveBranchId($request);

        return match ($type) {
            'sales' => (function () use ($branchId, $from, $to, $request) {
                $data = $this->reportService->salesByPeriod($branchId, $from, $to, $this->resolveGroup($request));

                return [
                    ['Periode', 'Jumlah Order', 'Omzet (Akrual)', 'Sudah Lunas', 'Belum Lunas'],
                    $data->map(fn ($r) => [$r->label, $r->order_count, $r->revenue, $r->paid_revenue, $r->revenue - $r->paid_revenue])->all(),
                    ['Total', (int) $data->sum('order_count'), (int) $data->sum('revenue'), (int) $data->sum('paid_revenue'), (int) ($data->sum('revenue') - $data->sum('paid_revenue'))],
                ];
            })(),
            'by-service' => (function () use ($branchId, $from, $to) {
                $data = $this->reportService->byService($branchId, $from, $to);

                return [
                    ['Kategori', 'Layanan', 'Satuan', 'Total Qty', 'Jumlah Order', 'Omzet'],
                    $data->map(fn ($r) => [$r->category, $r->service_name, $r->unit, (float) $r->total_qty, (int) $r->order_count, (int) $r->total_revenue])->all(),
                    ['Total', '', '', '', '', (int) $data->sum('total_revenue')],
                ];
            })(),
            'by-payment-method' => (function () use ($branchId, $from, $to) {
                $data = $this->reportService->byPaymentMethod($branchId, $from, $to);

                return [
                    ['Metode', 'Tipe', 'Jumlah Transaksi', 'Total Diterima'],
                    $data->map(fn ($r) => [$r->method_name, $r->method_type, (int) $r->payment_count, (int) $r->total])->all(),
                    ['Total', '', (int) $data->sum('payment_count'), (int) $data->sum('total')],
                ];
            })(),
            'receivables' => (function () use ($branchId) {
                $data = $this->reportService->receivables($branchId);

                return [
                    ['Nota', 'Pelanggan', 'Telepon', 'Diterima', 'Total', 'Dibayar', 'Sisa', 'Status Bayar'],
                    $data->map(fn ($o) => [
                        $o->order_number, $o->customer->name ?? '-', $o->customer->phone ?? '',
                        $o->received_at->format('d-m-Y H:i'), (int) $o->total_amount, (int) ($o->paid_total ?? 0),
                        $o->balance_due, $o->payment_status->label(),
                    ])->all(),
                    ['Total', '', '', '', (int) $data->sum('total_amount'), (int) $data->sum('paid_total'), (int) $data->sum('balance_due'), ''],
                ];
            })(),
        };
    }

    /**
     * Tentukan branch_id yang dipakai laporan.
     * - Non-owner: DIPAKSA cabang aktif; parameter `branch_id` di request diabaikan.
     * - Owner: boleh memilih cabang lewat `branch_id`; jika tidak, memakai cabang aktif.
     */
    private function resolveBranchId(Request $request): int
    {
        $user = $request->user();

        if ($user->isOwner() && $request->filled('branch_id')) {
            $branchId = (int) $request->input('branch_id');
            abort_unless(Branch::where('id', $branchId)->exists(), 422, 'Cabang tidak valid.');

            return $branchId;
        }

        $activeBranchId = $this->branchContext->id();
        abort_unless($activeBranchId, 400, 'Cabang aktif tidak ditemukan.');

        return (int) $activeBranchId;
    }

    private function resolveGroup(Request $request): string
    {
        return in_array($request->input('group'), ['day', 'week', 'month'], true)
            ? $request->input('group')
            : 'day';
    }

    private function baseViewData(Carbon $from, Carbon $to, int $branchId): array
    {
        $isOwner = auth()->user()->isOwner();

        return [
            'from' => $from,
            'to' => $to,
            'branchId' => $branchId,
            'branches' => $isOwner ? Branch::where('is_active', true)->orderBy('name')->get() : collect(),
            'isOwner' => $isOwner,
            'activeBranch' => Branch::find($branchId),
        ];
    }

    private function authorizeOwnerOnly(): void
    {
        abort_unless(auth()->user()->isOwner(), 403, 'Hanya owner yang dapat membuka laporan ini.');
    }
}
