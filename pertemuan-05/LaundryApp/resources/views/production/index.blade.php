@extends('layouts.app')

@section('title', 'Papan Produksi')

@section('content')
@php
    $svc = app(\App\Services\ItemStatusService::class);
    $canUpdate = auth()->user()->can('production.update');
@endphp

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h1 class="h4 mb-0">Papan Produksi</h1>
        <div class="small text-secondary">Cabang: {{ $activeBranch->name }}</div>
    </div>
    <form method="GET" class="d-flex gap-2">
        <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari nota / pelanggan" class="form-control form-control-sm" style="width: 16rem">
        <button class="btn btn-dark btn-sm">Cari</button>
        @if(request('q'))<a href="{{ route('production.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>@endif
    </form>
</div>

<div class="overflow-x-auto pb-3">
    <div class="d-flex gap-3 align-items-start" style="min-width: max-content">
        @foreach($stageLabels as $stageKey => $stageLabel)
            @php $cards = $board[$stageKey] ?? []; @endphp
            <div class="card shadow-sm bg-body-secondary border-0 flex-shrink-0" style="width: 18rem" data-stage="{{ $stageKey }}">
                <div class="card-header d-flex justify-content-between align-items-center py-2">
                    <span class="fw-semibold small">{{ $stageLabel }}</span>
                    <span class="badge rounded-pill text-bg-light border">{{ count($cards) }}</span>
                </div>
                <div class="p-2 d-flex flex-column gap-2 overflow-y-auto" style="max-height: 65vh">
                    @forelse($cards as $row)
                        @php
                            $item = $row['item'];
                            $order = $row['order'];
                            $next = $svc->nextStage($item);
                            $prev = $svc->previousStage($item);
                        @endphp
                        <div class="card card-body p-2 small">
                            <div class="d-flex justify-content-between align-items-start">
                                <a class="font-monospace fw-semibold text-decoration-none" href="{{ route('production.show', $order) }}">{{ $order->order_number }}</a>
                                <span class="text-secondary" style="font-size: .7rem">{{ $order->received_at->format('d/m H:i') }}</span>
                            </div>
                            <div class="mt-1">{{ $item->service_name_snapshot }}</div>
                            <div class="text-secondary" style="font-size: .75rem">
                                <x-qty :value="$item->quantity" /> {{ $item->unit_snapshot }} · {{ $order->customer->name }}
                            </div>
                            @if($order->estimated_completion_at)
                                <div class="text-secondary" style="font-size: .7rem">Est. {{ $order->estimated_completion_at->format('d/m H:i') }}</div>
                            @endif

                            <div class="d-flex gap-1 mt-2 align-items-center">
                                @if($canUpdate)
                                    @if($prev)
                                        <button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2"
                                                data-bs-toggle="modal" data-bs-target="#regressModal"
                                                data-action="{{ route('production.regress', [$order, $item]) }}"
                                                data-info="{{ $order->order_number }} · {{ $item->service_name_snapshot }}: {{ $svc->stageLabel($item->status) }} → {{ $svc->stageLabel($prev) }}">
                                            ← Prev
                                        </button>
                                    @endif
                                    @if($next)
                                        <form method="POST" action="{{ route('production.advance', [$order, $item]) }}" class="d-inline">
                                            @csrf
                                            <input type="hidden" name="note" value="">
                                            <button class="btn btn-primary btn-sm py-0 px-2">Next →</button>
                                        </form>
                                    @else
                                        <span class="text-success fw-medium">✓ Siap</span>
                                    @endif
                                @elseif(!$next)
                                    <span class="text-success fw-medium">✓ Siap</span>
                                @endif
                                <a href="{{ route('production.show', $order) }}" class="ms-auto text-secondary" style="font-size: .75rem">detail</a>
                            </div>
                        </div>
                    @empty
                        <div class="text-center text-secondary py-4 small">—</div>
                    @endforelse
                </div>
            </div>
        @endforeach
    </div>
</div>

@if($canUpdate)
    @include('production._regress-modal')
@endif
@endsection
