@extends('layouts.app')

@section('title', 'Dashboard Cabang')

@section('content')
<div class="mx-auto" style="max-width: 1200px">
    <div class="mb-3">
        <h1 class="h3 mb-0">Dashboard Cabang</h1>
        <p class="text-secondary small mb-0">Cabang: {{ $activeBranch->name }} · operasional hari ini</p>
    </div>

    {{-- KPI --}}
    <div class="row g-3 mb-3">
        <div class="col-6 col-md-3"><div class="card shadow-sm h-100"><div class="card-body">
            <div class="small text-uppercase text-secondary">Order Hari Ini</div>
            <div class="fs-3 fw-bold">{{ $ordersToday }}</div>
        </div></div></div>
        @can('reports.view')
            <div class="col-6 col-md-3"><div class="card shadow-sm h-100"><div class="card-body">
                <div class="small text-uppercase text-secondary">Omzet Hari Ini</div>
                <div class="fs-4 fw-bold"><x-money :value="$revenueToday" /></div>
            </div></div></div>
        @endcan
        <div class="col-6 col-md-3"><div class="card shadow-sm h-100"><div class="card-body">
            <div class="small text-uppercase text-secondary">Dalam Proses</div>
            <div class="fs-3 fw-bold">{{ $inProcess }}</div>
        </div></div></div>
        <div class="col-6 col-md-3"><div class="card shadow-sm h-100"><div class="card-body">
            <div class="small text-uppercase text-secondary">Siap Diambil</div>
            <div class="fs-3 fw-bold text-success">{{ $ready }}</div>
        </div></div></div>
    </div>

    @if($unpaidCount > 0 && auth()->user()->can('reports.view'))
        <div class="alert alert-warning py-2 small">
            Ada <strong>{{ $unpaidCount }}</strong> order aktif yang belum lunas.
            <a href="{{ route('reports.receivables') }}" class="alert-link">Lihat piutang →</a>
        </div>
    @endif

    <div class="row g-3 mb-3">
        {{-- Antrean produksi --}}
        <div class="col-lg-8">
            <div class="card shadow-sm h-100"><div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h2 class="h6 mb-0">Antrean Produksi <span class="text-secondary fw-normal">(prioritas estimasi)</span></h2>
                    @can('production.view')<a href="{{ route('production.index') }}" class="small">Papan produksi →</a>@endcan
                </div>
                @if($productionQueue->isEmpty())
                    <div class="text-secondary small">Tidak ada order aktif.</div>
                @else
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead class="table-light"><tr><th>Nota</th><th>Pelanggan</th><th>Status</th><th>Estimasi</th></tr></thead>
                            <tbody>
                            @foreach($productionQueue as $o)
                                <tr>
                                    <td class="font-monospace small">
                                        @can('orders.view')<a href="{{ route('orders.show', $o) }}">{{ $o->order_number }}</a>@else{{ $o->order_number }}@endcan
                                    </td>
                                    <td>{{ $o->customer->name ?? '-' }}</td>
                                    <td><x-badge :status="$o->status" /></td>
                                    <td class="small">{{ $o->estimated_completion_at?->format('d-m H:i') ?? '-' }}</td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div></div>
        </div>

        {{-- Sesi kas --}}
        @can('cash.manage')
            <div class="col-lg-4">
                <div class="card shadow-sm h-100"><div class="card-body">
                    <h2 class="h6 mb-2">Sesi Kas</h2>
                    @if($cashSession)
                        <div class="text-success fw-semibold">Terbuka</div>
                        <div class="small text-secondary">Sejak {{ $cashSession->opened_at->format('d-m-Y H:i') }}</div>
                        <div class="small mt-2">Kas awal: <strong><x-money :value="$cashSession->opening_cash" /></strong></div>
                        <a href="{{ route('cash.index') }}" class="btn btn-sm btn-danger mt-3">Tutup Kasir</a>
                    @else
                        <div class="small text-secondary mb-2">Belum ada sesi terbuka.</div>
                        <a href="{{ route('cash.index') }}" class="btn btn-sm btn-primary">Buka Kasir</a>
                    @endif
                </div></div>
            </div>
        @endcan
    </div>

    {{-- Transaksi terbaru --}}
    <div class="card shadow-sm">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <h2 class="h6 mb-0">Transaksi Terbaru</h2>
            @can('orders.view')<a href="{{ route('orders.index') }}" class="small">Semua order →</a>@endcan
        </div>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light"><tr>
                    <th>Nota</th><th>Pelanggan</th><th class="text-end">Total</th><th class="text-center">Status</th><th class="text-center">Bayar</th><th>Waktu</th>
                </tr></thead>
                <tbody>
                @forelse($recentOrders as $o)
                    <tr>
                        <td class="font-monospace small">
                            @can('orders.view')<a href="{{ route('orders.show', $o) }}">{{ $o->order_number }}</a>@else{{ $o->order_number }}@endcan
                        </td>
                        <td>{{ $o->customer->name ?? '-' }}</td>
                        <td class="text-end"><x-money :value="$o->total_amount" /></td>
                        <td class="text-center"><x-badge :status="$o->status" /></td>
                        <td class="text-center"><x-badge :status="$o->payment_status" /></td>
                        <td class="small">{{ $o->received_at->format('d-m H:i') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-secondary py-4">Belum ada order.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
