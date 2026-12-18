@props(['status'])
@php $svc = app(\App\Services\ItemStatusService::class); @endphp
<span class="badge text-bg-{{ $svc->stageColor((string) $status) }}">{{ $svc->stageLabel((string) $status) }}</span>
