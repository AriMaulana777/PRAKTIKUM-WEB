@props(['href' => null, 'variant' => 'primary', 'type' => 'submit'])
@php
    $cls = match ($variant) {
        'secondary' => 'btn btn-outline-secondary',
        'danger' => 'btn btn-danger',
        'success' => 'btn btn-success',
        default => 'btn btn-dark',
    };
@endphp
@if($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $cls]) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $cls]) }}>{{ $slot }}</button>
@endif
