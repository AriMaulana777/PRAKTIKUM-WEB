@extends('layouts.app')

@section('title', 'Dashboard Owner')

@section('content')
@php
    $labels = \App\Models\Order::statusLabels();
    $range = fn ($f, $t) => route('dashboard', ['from' => $f->format('Y-m-d'), 'to' => $t->format('Y-m-d')]);
@endphp
<div class="mx-auto" style="max-width: 1300px">
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-3">
        <div>
            <h1 class="h3 mb-0">Dashboard Owner</h1>
            <p class="text-secondary small mb-0">
                Konsolidasi semua cabang · {{ $from->format('d-m-Y') }} s.d. {{ $to->format('d-m-Y') }}
            </p>
        </div>
        <div class="d-flex flex-wrap gap-2 align-items-end">
            <div class="btn-group btn-group-sm" role="group" aria-label="Rentang cepat">
                <a href="{{ $range(now(), now()) }}" class="btn btn-outline-secondary">Hari ini</a>
                <a href="{{ $range(now()->subDays(6), now()) }}" class="btn btn-outline-secondary">7 hari</a>
                <a href="{{ $range(now()->startOfMonth(), now()) }}" class="btn btn-outline-secondary">Bulan ini</a>
            </div>
            <form method="GET" class="d-flex gap-2 align-items-end">
                <div>
                    <label class="form-label small text-secondary mb-0">Dari</label>
                    <input type="date" name="from" value="{{ $from->format('Y-m-d') }}" class="form-control form-control-sm">
                </div>
                <div>
                    <label class="form-label small text-secondary mb-0">Sampai</label>
                    <input type="date" name="to" value="{{ $to->format('Y-m-d') }}" class="form-control form-control-sm">
                </div>
                <button class="btn btn-dark btn-sm">Terapkan</button>
            </form>
        </div>
    </div>

    {{-- KPI utama --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3"><div class="card shadow-sm h-100"><div class="card-body">
            <div class="small text-uppercase text-secondary">Omzet <span class="text-lowercase">(nilai order)</span></div>
            <div class="fs-4 fw-bold"><x-money :value="$totals->revenue" /></div>
        </div></div></div>
        <div class="col-6 col-md-3"><div class="card shadow-sm h-100"><div class="card-body">
            <div class="small text-uppercase text-secondary">Order</div>
            <div class="fs-4 fw-bold">{{ number_format($totals->order_count, 0, ',', '.') }}</div>
        </div></div></div>
        <div class="col-6 col-md-3"><div class="card shadow-sm h-100"><div class="card-body">
            <div class="small text-uppercase text-secondary">Rata-rata Order</div>
            <div class="fs-4 fw-bold"><x-money :value="$totals->avg_order" /></div>
        </div></div></div>
        <div class="col-6 col-md-3"><div class="card shadow-sm h-100"><div class="card-body">
            <div class="small text-uppercase text-secondary">Order Belum Lunas</div>
            <div class="fs-4 fw-bold text-danger">{{ number_format($unpaidCount, 0, ',', '.') }}</div>
        </div></div></div>
    </div>

    <div class="row g-3 mb-4">
        {{-- Tren harian --}}
        <div class="col-lg-8">
            <div class="card shadow-sm h-100"><div class="card-body">
                <h2 class="h6 mb-3">Omzet Harian</h2>
                @if($dailyTrend->isEmpty())
                    <div class="text-secondary small">Tidak ada data pada rentang ini.</div>
                @else
                    <div class="d-flex align-items-end gap-1 border-bottom pb-1 overflow-x-auto" style="height: 12rem">
                        @foreach($dailyTrend as $row)
                            <div class="flex-fill d-flex flex-column align-items-center justify-content-end h-100" style="min-width: 1.4rem">
                                <div class="text-secondary text-nowrap mb-1" style="font-size: 9px">
                                    @if($row->revenue > 0){{ number_format($row->revenue / 1000, 0) }}k @endif
                                </div>
                                <div class="w-100 bg-primary rounded-top"
                                     style="height: {{ $row->pct }}%; min-height: {{ $row->revenue > 0 ? 2 : 0 }}px"
                                     title="{{ \Carbon\Carbon::parse($row->d)->format('d-m-Y') }} — Rp {{ number_format($row->revenue, 0, ',', '.') }} ({{ $row->order_count }} order)"></div>
                                <div class="text-secondary mt-1" style="font-size: 9px">{{ \Carbon\Carbon::parse($row->d)->format('d') }}</div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div></div>
        </div>

        {{-- Status & metode bayar --}}
        <div class="col-lg-4 d-flex flex-column gap-3">
            <div class="card shadow-sm"><div class="card-body">
                <h2 class="h6 mb-2">Status Order</h2>
                <ul class="list-unstyled small mb-0">
                    @forelse($byStatus as $status => $total)
                        <li class="d-flex justify-content-between"><span class="text-secondary">{{ $labels[$status] ?? $status }}</span><span class="fw-semibold">{{ $total }}</span></li>
                    @empty
                        <li class="text-secondary">Tidak ada data.</li>
                    @endforelse
                </ul>
            </div></div>
            <div class="card shadow-sm"><div class="card-body">
                <h2 class="h6 mb-2">Penerimaan per Metode <span class="text-secondary fw-normal small">(kas)</span></h2>
                <ul class="list-unstyled small mb-0">
                    @forelse($byPaymentMethod as $p)
                        <li class="d-flex justify-content-between"><span class="text-secondary">{{ $p->method_name }}</span><span class="fw-semibold"><x-money :value="$p->total" /></span></li>
                    @empty
                        <li class="text-secondary">Belum ada pembayaran pada periode ini.</li>
                    @endforelse
                </ul>
            </div></div>
        </div>
    </div>

    {{-- Performa cabang --}}
    <div class="card shadow-sm">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <h2 class="h6 mb-0">Performa Cabang</h2>
            <a href="{{ route('reports.by-branch', ['from' => $from->format('Y-m-d'), 'to' => $to->format('Y-m-d')]) }}" class="small">Laporan per cabang →</a>
        </div>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light"><tr>
                    <th>Cabang</th><th class="text-end">Order</th><th class="text-end">Omzet</th><th class="text-end">Rata-rata</th>
                </tr></thead>
                <tbody>
                @forelse($byBranch as $b)
                    <tr>
                        <td>{{ $b->branch_name }} <span class="small text-secondary">({{ $b->branch_code }})</span></td>
                        <td class="text-end">{{ number_format($b->order_count, 0, ',', '.') }}</td>
                        <td class="text-end"><x-money :value="$b->revenue" /></td>
                        <td class="text-end"><x-money :value="$b->avg_order" /></td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-center text-secondary py-4">Belum ada data.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
