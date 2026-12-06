@props(['label', 'name', 'options', 'value' => null, 'placeholder' => null])
@php $lw = $attributes->whereStartsWith('wire:model')->isNotEmpty(); @endphp
<div {{ $attributes->only('class')->merge(['class' => 'mb-3']) }}>
    <label for="{{ $name }}" class="form-label">{{ $label }}</label>
    <select id="{{ $name }}" name="{{ $name }}" {{ $attributes->except('class') }}
            class="form-select @error($name) is-invalid @enderror">
        @if($placeholder)<option value="">{{ $placeholder }}</option>@endif
        @foreach($options as $k => $v)
            <option value="{{ $k }}" @selected(!$lw && (string) old($name, $value) === (string) $k)>{{ $v }}</option>
        @endforeach
    </select>
    @error($name)<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>
