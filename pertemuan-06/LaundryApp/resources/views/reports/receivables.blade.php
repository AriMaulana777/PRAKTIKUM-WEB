@extends('layouts.app')

@section('title', 'Piutang')

@section('content')
<div class="mx-auto" style="max-width: 1100px">
    <x-page-title title="Piutang (Order Aktif Belum Lunas)">
        <a href="{{ route('reports.index') }}" class="btn btn-outline-secondary btn-sm">‹ Semua laporan</a>
    </x-page-title>

    @include('reports._filters', ['showDates' => false, 'exportType' => 'receivables'])

    <div class="card shadow-sm mb-3"><div class="card-body py-2">
        <div class="small text-secondary">Total Piutang</div>
        <div class="fs-4 fw-bold text-danger"><x-money :value="$totalRemaining" /></div>
        <div class="small text-secondary">{{ $rows->count() }} order belum lunas</div>
    </div></div>

    <div class="card shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light"><tr>
                    <th>Nota</th><th>Pelanggan</th><th>Diterima</th>
                    <th class="text-end">Total</th><th class="text-end">Dibayar</th><th class="text-end">Sisa</th>
                    <th class="text-center">Status</th><th></th>
                </tr></thead>
                <tbody>
                @forelse($rows as $o)
                    <tr>
                        <td class="font-monospace small">
                            @can('orders.view')<a href="{{ route('orders.show', $o) }}">{{ $o->order_number }}</a>@else{{ $o->order_number }}@endcan
                        </td>
                        <td>{{ $o->customer->name ?? '-' }}<div class="small text-secondary">{{ $o->customer->phone ?? '' }}</div></td>
                        <td class="small">{{ $o->received_at->format('d-m-Y H:i') }}</td>
                        <td class="text-end"><x-money :value="$o->total_amount" /></td>
                        <td class="text-end text-success"><x-money :value="$o->paid_total ?? 0" /></td>
                        <td class="text-end fw-semibold text-danger"><x-money :value="$o->balance_due" /></td>
                        <td class="text-center"><x-badge :status="$o->payment_status" /></td>
                        <td class="text-end">
                            @can('payments.create')<a href="{{ route('payments.create', $o) }}" class="btn btn-sm btn-outline-primary">Bayar</a>@endcan
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center text-secondary py-4">Tidak ada piutang.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
