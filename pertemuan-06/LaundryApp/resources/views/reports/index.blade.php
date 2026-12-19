@extends('layouts.app')

@section('title', 'Laporan')

@section('content')
<div class="mx-auto" style="max-width: 960px">
    <x-page-title title="Laporan" />

    <div class="row g-3">
        <div class="col-md-6">
            <a href="{{ route('reports.sales') }}" class="card shadow-sm h-100 text-decoration-none text-body">
                <div class="card-body">
                    <div class="fw-semibold">Penjualan per Periode</div>
                    <div class="small text-secondary">Omzet akrual harian dalam rentang tanggal.</div>
                </div>
            </a>
        </div>
        <div class="col-md-6">
            <a href="{{ route('reports.by-service') }}" class="card shadow-sm h-100 text-decoration-none text-body">
                <div class="card-body">
                    <div class="fw-semibold">Penjualan per Layanan</div>
                    <div class="small text-secondary">Total qty dan omzet per layanan &amp; kategori.</div>
                </div>
            </a>
        </div>
        <div class="col-md-6">
            <a href="{{ route('reports.by-payment-method') }}" class="card shadow-sm h-100 text-decoration-none text-body">
                <div class="card-body">
                    <div class="fw-semibold">Penerimaan per Metode Bayar</div>
                    <div class="small text-secondary">Kas basis dari tabel pembayaran.</div>
                </div>
            </a>
        </div>
        @if(auth()->user()->isOwner())
            <div class="col-md-6">
                <a href="{{ route('reports.by-branch') }}" class="card shadow-sm h-100 text-decoration-none text-body">
                    <div class="card-body">
                        <div class="fw-semibold">Penjualan per Cabang</div>
                        <div class="small text-secondary">Konsolidasi semua cabang (khusus owner).</div>
                    </div>
                </a>
            </div>
        @endif
        <div class="col-md-6">
            <a href="{{ route('reports.receivables') }}" class="card shadow-sm h-100 text-decoration-none text-body">
                <div class="card-body">
                    <div class="fw-semibold">Piutang</div>
                    <div class="small text-secondary">Order aktif yang belum lunas.</div>
                </div>
            </a>
        </div>
    </div>

    <div class="small text-secondary mt-3">
        <strong>Definisi.</strong> Omzet (akrual) = total order berdasarkan tanggal diterima, tidak termasuk yang dibatalkan.
        Kas masuk = pembayaran yang tercatat, berdasarkan tanggal bayar. Piutang = total order dikurangi pembayaran, untuk order aktif.
        @unless(auth()->user()->isOwner()) Laporan terkunci pada cabang aktif Anda. @endunless
    </div>
</div>
@endsection
