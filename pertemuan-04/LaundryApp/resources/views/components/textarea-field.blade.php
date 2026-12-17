@props(['label', 'name', 'value' => null, 'rows' => 3])
@php $lw = $attributes->whereStartsWith('wire:model')->isNotEmpty(); @endphp
<div {{ $attributes->only('class')->merge(['class' => 'mb-3']) }}>
    <label for="{{ $name }}" class="form-label">{{ $label }}</label>
    <textarea id="{{ $name }}" name="{{ $name }}" rows="{{ $rows }}" {{ $attributes->except('class') }}
              class="form-control @error($name) is-invalid @enderror">@unless($lw){{ old($name, $value) }}@endunless</textarea>
    @error($name)<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>
