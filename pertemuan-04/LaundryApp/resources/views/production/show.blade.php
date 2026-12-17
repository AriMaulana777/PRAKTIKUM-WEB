@extends('layouts.app')

@section('title', 'Produksi Order '.$order->order_number)

@section('content')
@php
    $svc = app(\App\Services\ItemStatusService::class);
    $closed = in_array($order->status, [\App\Enums\OrderStatus::Completed, \App\Enums\OrderStatus::Cancelled], true);
    $canUpdate = !$closed && auth()->user()->can('updateProduction', $order);
@endphp

<div class="mx-auto" style="max-width: 1000px">
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
        <div>
            <a href="{{ route('production.index') }}" class="small">← Papan Produksi</a>
            <h1 class="h4 font-monospace mb-0">{{ $order->order_number }}</h1>
            <div class="small text-secondary">
                {{ $order->customer->name }} · Estimasi {{ $order->estimated_completion_at?->format('d-m-Y H:i') ?? '-' }}
                · <x-badge :status="$order->status" />
            </div>
        </div>
        <div class="d-flex flex-wrap gap-2 align-items-center">
            <a href="{{ route('orders.show', $order) }}" class="btn btn-outline-secondary btn-sm">Lihat Order</a>

            @can('handover', $order)
                @if($order->status === \App\Enums\OrderStatus::Ready)
                    <form method="POST" action="{{ route('production.handover', $order) }}"
                          onsubmit="return confirm('Serahkan order ini ke pelanggan?')"
                          class="d-flex flex-wrap gap-2 align-items-center">
                        @csrf
                        @if($order->payment_status !== \App\Enums\PaymentStatus::Paid)
                            <span class="small text-warning-emphasis">Belum lunas (sisa <x-money :value="$order->remaining" />)</span>
                            @can('orders.handover_unpaid')
                                <label class="form-check small mb-0">
                                    <input type="checkbox" class="form-check-input" name="receivable" value="1"> piutang (disetujui)
                                </label>
                            @endcan
                        @endif
                        <button class="btn btn-success btn-sm">Serahkan ke Pelanggan</button>
                    </form>
                @endif
            @endcan
        </div>
    </div>

    <div class="d-flex flex-column gap-3">
        @foreach($order->items as $item)
            @php
                $stages = $itemStages[$item->id] ?? [];
                $idx = array_search($item->status, $stages, true);
                $currentIdx = $idx === false ? -1 : $idx;
                $next = $itemNext[$item->id] ?? null;
                $prev = $itemPrev[$item->id] ?? null;
            @endphp
            <div class="card shadow-sm card-body">
                <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
                    <div>
                        <div class="fw-semibold">{{ $item->service_name_snapshot }}</div>
                        <div class="small text-secondary">
                            <x-qty :value="$item->quantity" /> {{ $item->unit_snapshot }} · {{ $item->service->category->name ?? '-' }}
                            @if($item->item_notes) · {{ $item->item_notes }}@endif
                        </div>
                    </div>
                    @if($canUpdate)
                        <div class="d-flex gap-2">
                            @if($prev)
                                <button type="button" class="btn btn-outline-secondary btn-sm"
                                        data-bs-toggle="modal" data-bs-target="#regressModal"
                                        data-action="{{ route('production.regress', [$order, $item]) }}"
                                        data-info="{{ $item->service_name_snapshot }}: {{ $svc->stageLabel($item->status) }} → {{ $svc->stageLabel($prev) }}">
                                    ← {{ $stageLabels[$prev] ?? $prev }}
                                </button>
                            @endif
                            @if($next)
                                <form method="POST" action="{{ route('production.advance', [$order, $item]) }}">
                                    @csrf
                                    <input type="hidden" name="note" value="">
                                    <button class="btn btn-primary btn-sm">{{ $stageLabels[$next] ?? $next }} →</button>
                                </form>
                            @endif
                        </div>
                    @endif
                </div>

                {{-- Progress bar tahap --}}
                <div class="d-flex align-items-center gap-1 overflow-x-auto pb-1">
                    @foreach($stages as $i => $stage)
                        @php
                            $done = $i < $currentIdx;
                            $active = $i === $currentIdx;
                        @endphp
                        <div class="d-flex align-items-center flex-shrink-0">
                            <span class="badge fw-normal {{ $active ? 'text-bg-primary fw-semibold' : ($done ? 'text-bg-success-subtle text-success-emphasis' : 'text-bg-light border text-secondary') }}">
                                {{ $stageLabels[$stage] ?? $stage }}
                            </span>
                            @if(!$loop->last)
                                <span class="border-top border-2 {{ $done ? 'border-success' : '' }}" style="width: 1rem"></span>
                            @endif
                        </div>
                    @endforeach
                </div>

                {{-- Timeline histori --}}
                @if($item->statusHistories->isNotEmpty())
                    <div class="mt-3 small text-secondary">
                        <div class="fw-semibold text-body mb-1">Riwayat</div>
                        <ul class="mb-0 ps-3">
                            @foreach($item->statusHistories as $h)
                                <li>
                                    {{ $h->created_at?->format('d-m-Y H:i') }} — {{ $h->changedBy->name ?? '-' }}:
                                    {{ $h->from_status ? ($stageLabels[$h->from_status] ?? $h->from_status) : '—' }}
                                    → <strong class="text-body">{{ $stageLabels[$h->to_status] ?? $h->to_status }}</strong>
                                    @if($h->note)<em>({{ $h->note }})</em>@endif
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </div>
        @endforeach
    </div>
</div>

@if($canUpdate)
    @include('production._regress-modal')
@endif
@endsection
