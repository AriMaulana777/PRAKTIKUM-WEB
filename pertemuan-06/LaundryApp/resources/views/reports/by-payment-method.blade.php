@extends('layouts.app')

@section('title', 'Laporan Metode Bayar')

@section('content')
<div class="mx-auto" style="max-width: 860px">
    <x-page-title title="Penerimaan per Metode Bayar">
        <a href="{{ route('reports.index') }}" class="btn btn-outline-secondary btn-sm">‹ Semua laporan</a>
    </x-page-title>

    @include('reports._filters', ['exportType' => 'by-payment-method'])

    <div class="card shadow-sm mb-3"><div class="card-body py-2">
        <div class="small text-secondary">Total Diterima (kas)</div>
        <div class="fs-4 fw-bold"><x-money :value="$total" /></div>
    </div></div>

    <div class="card shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light"><tr>
                    <th>Metode</th><th>Tipe</th><th class="text-end">Transaksi</th><th class="text-end">Total</th>
                </tr></thead>
                <tbody>
                @forelse($rows as $r)
                    <tr>
                        <td>{{ $r->method_name }}</td>
                        <td class="small text-secondary">{{ $r->method_type }}</td>
                        <td class="text-end">{{ $r->payment_count }}</td>
                        <td class="text-end"><x-money :value="$r->total" /></td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-center text-secondary py-4">Tidak ada pembayaran.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <p class="small text-secondary mt-2">Basis kas: pembayaran berstatus tercatat, berdasarkan tanggal bayar.</p>
</div>
@endsection
