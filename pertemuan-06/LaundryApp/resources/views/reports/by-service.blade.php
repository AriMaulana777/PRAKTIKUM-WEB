@extends('layouts.app')

@section('title', 'Laporan per Layanan')

@section('content')
<div class="mx-auto" style="max-width: 960px">
    <x-page-title title="Penjualan per Layanan">
        <a href="{{ route('reports.index') }}" class="btn btn-outline-secondary btn-sm">‹ Semua laporan</a>
    </x-page-title>

    @include('reports._filters', ['exportType' => 'by-service'])

    <div class="row g-3 mb-3">
        <div class="col-6"><div class="card shadow-sm"><div class="card-body py-2">
            <div class="small text-secondary">Total Omzet</div>
            <div class="fs-5 fw-bold"><x-money :value="$summary['revenue']" /></div>
        </div></div></div>
        <div class="col-6"><div class="card shadow-sm"><div class="card-body py-2">
            <div class="small text-secondary">Qty per Satuan</div>
            <div class="fw-semibold">
                @forelse($summary['qty_per_unit'] as $unit => $qty)
                    <x-qty :value="$qty" /> {{ $unit }}@if(!$loop->last) · @endif
                @empty
                    -
                @endforelse
            </div>
        </div></div></div>
    </div>

    <div class="card shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light"><tr>
                    <th>Kategori</th><th>Layanan</th><th class="text-center">Satuan</th>
                    <th class="text-end">Total Qty</th><th class="text-end">Order</th><th class="text-end">Omzet</th>
                </tr></thead>
                <tbody>
                @forelse($rows as $r)
                    <tr>
                        <td class="text-secondary">{{ $r->category }}</td>
                        <td>{{ $r->service_name }}</td>
                        <td class="text-center small">{{ $r->unit }}</td>
                        <td class="text-end"><x-qty :value="$r->total_qty" /></td>
                        <td class="text-end">{{ $r->order_count }}</td>
                        <td class="text-end"><x-money :value="$r->total_revenue" /></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-secondary py-4">Tidak ada data.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <p class="small text-secondary mt-2">Catatan: nama layanan mengikuti master data saat ini.</p>
</div>
@endsection
