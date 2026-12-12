<?php

namespace App\Http\Controllers;

use App\Services\ReportAccess;
use App\Services\ReportService;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    /** Ekspor CSV (tampilan laporan ada di komponen Livewire Reports\Viewer). */
    public function export(Request $request, string $type, ReportService $reports)
    {
        abort_unless(array_key_exists($type, ReportService::TYPES), 404);

        $user = $request->user();
        abort_unless(ReportAccess::canView($user, $type), 403);
        abort_unless($user->can('reports.export'), 403);

        [$from, $to] = ReportAccess::range($user, $request->query('from'), $request->query('to'));
        $branchIds = ReportAccess::resolveBranchIds($user, $request->integer('branch_id') ?: null);
        $group = $user->can('reports.full') && in_array($request->query('group'), ['day', 'week', 'month'], true)
            ? $request->query('group') : 'day';

        $report = $reports->build($type, $branchIds, $from->toDateString(), $to->toDateString(), $group);

        return response()->streamDownload(function () use ($report) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM agar Excel membaca UTF-8

            fputcsv($out, array_column($report['headers'], 0), ',', '"', '\\');

            $safe = fn ($v) => is_string($v) && preg_match('/^[=+\-@\t\r]/', $v) ? "'".$v : $v;

            foreach ($report['rows'] as $row) {
                fputcsv($out, array_map($safe, $row), ',', '"', '\\');
            }
            if (!empty($report['totals'])) {
                fputcsv($out, $report['totals'], ',', '"', '\\');
            }
            fclose($out);
        }, "laporan-{$type}-{$from->format('Ymd')}-{$to->format('Ymd')}.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
