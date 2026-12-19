@extends('layouts.app')

@section('title', 'Laporan per Cabang')

@section('content')
<div class="mx-auto" style="max-width: 860px">
    <x-page-title title="Penjualan per Cabang">
        <a href="{{ route('reports.index') }}" class="btn btn-outline-secondary btn-sm">‹ Semua laporan</a>
    </x-page-title>

    @include('reports._filters', ['showBranch' => false, 'exportType' => 'by-branch'])

    <div class="row g-3 mb-3">
        <div class="col-6"><div class="card shadow-sm"><div class="card-body py-2">
            <div class="small text-secondary">Total Omzet</div>
            <div class="fs-5 fw-bold"><x-money :value="$totalRevenue" /></div>
        </div></div></div>
        <div class="col-6"><div class="card shadow-sm"><div class="card-body py-2">
            <div class="small text-secondary">Total Order</div>
            <div class="fs-5 fw-bold">{{ number_format($totalOrders, 0, ',', '.') }}</div>
        </div></div></div>
    </div>

    <div class="card shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light"><tr>
                    <th>Cabang</th><th class="text-end">Order</th><th class="text-end">Omzet</th><th class="text-end">Rata-rata</th>
                </tr></thead>
                <tbody>
                @forelse($rows as $r)
                    <tr>
                        <td>{{ $r->branch_name }} <span class="small text-secondary">({{ $r->branch_code }})</span></td>
                        <td class="text-end">{{ $r->order_count }}</td>
                        <td class="text-end"><x-money :value="$r->revenue" /></td>
                        <td class="text-end"><x-money :value="$r->avg_order" /></td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-center text-secondary py-4">Tidak ada data.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
