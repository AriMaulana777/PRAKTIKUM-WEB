@extends('layouts.app')

@section('title', 'Laporan Penjualan')

@section('content')
<div class="mx-auto" style="max-width: 960px">
    <x-page-title title="Penjualan per Periode">
        <a href="{{ route('reports.index') }}" class="btn btn-outline-secondary btn-sm">‹ Semua laporan</a>
    </x-page-title>

    @include('reports._filters', ['exportType' => 'sales'])

    <div class="row g-3 mb-3">
        <div class="col-4"><div class="card shadow-sm"><div class="card-body py-2">
            <div class="small text-secondary">Total Order</div>
            <div class="fs-5 fw-bold">{{ number_format($summary['orders'], 0, ',', '.') }}</div>
        </div></div></div>
        <div class="col-4"><div class="card shadow-sm"><div class="card-body py-2">
            <div class="small text-secondary">Omzet (Akrual)</div>
            <div class="fs-5 fw-bold"><x-money :value="$summary['revenue']" /></div>
        </div></div></div>
        <div class="col-4"><div class="card shadow-sm"><div class="card-body py-2">
            <div class="small text-secondary">Sudah Lunas</div>
            <div class="fs-5 fw-bold text-success"><x-money :value="$summary['paid']" /></div>
        </div></div></div>
    </div>

    <div class="card shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light"><tr>
                    <th>{{ ['day' => 'Tanggal', 'week' => 'Minggu', 'month' => 'Bulan'][$group] }}</th>
                    <th class="text-end">Order</th><th class="text-end">Omzet</th>
                    <th class="text-end">Sudah Lunas</th><th class="text-end">Belum Lunas</th>
                </tr></thead>
                <tbody>
                @forelse($rows as $r)
                    <tr>
                        <td>{{ $r->label }}</td>
                        <td class="text-end">{{ $r->order_count }}</td>
                        <td class="text-end"><x-money :value="$r->revenue" /></td>
                        <td class="text-end text-success"><x-money :value="$r->paid_revenue" /></td>
                        <td class="text-end text-danger"><x-money :value="$r->revenue - $r->paid_revenue" /></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-secondary py-4">Tidak ada data.</td></tr>
                @endforelse
                </tbody>
                @if($rows->count() > 0)
                    <tfoot class="table-secondary fw-semibold"><tr>
                        <td>Total</td>
                        <td class="text-end">{{ number_format($summary['orders'], 0, ',', '.') }}</td>
                        <td class="text-end"><x-money :value="$summary['revenue']" /></td>
                        <td class="text-end"><x-money :value="$summary['paid']" /></td>
                        <td class="text-end"><x-money :value="$summary['revenue'] - $summary['paid']" /></td>
                    </tr></tfoot>
                @endif
            </table>
        </div>
    </div>
    <p class="small text-secondary mt-2">Omzet = nilai order (akrual) berdasarkan tanggal diterima, tidak termasuk order dibatalkan. “Sudah Lunas” = order berstatus lunas.</p>
</div>
@endsection
