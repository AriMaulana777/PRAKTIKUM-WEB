@props(['label', 'name', 'type' => 'text', 'value' => null, 'hint' => null])
@php $lw = $attributes->whereStartsWith('wire:model')->isNotEmpty(); @endphp
<div {{ $attributes->only('class')->merge(['class' => 'mb-3']) }}>
    <label for="{{ $name }}" class="form-label">{{ $label }}</label>
    <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}"
           @unless($lw) value="{{ $type === 'password' ? '' : old($name, $value) }}" @endunless
           {{ $attributes->except('class') }}
           class="form-control @error($name) is-invalid @enderror">
    @if($hint)<div class="form-text">{{ $hint }}</div>@endif
    @error($name)<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>
