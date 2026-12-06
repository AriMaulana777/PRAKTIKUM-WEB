@props(['status'])
@php
    $bs = ['gray' => 'secondary', 'blue' => 'primary', 'green' => 'success', 'red' => 'danger', 'yellow' => 'warning', 'slate' => 'dark'][$status->color()] ?? 'secondary';
@endphp
<span class="badge text-bg-{{ $bs }}">{{ $status->label() }}</span>
