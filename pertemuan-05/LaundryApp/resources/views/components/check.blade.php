@props(['label', 'name', 'checked' => false])
<div {{ $attributes->only('class')->merge(['class' => 'mb-3']) }}>
    <input type="hidden" name="{{ $name }}" value="0">
    <div class="form-check">
        <input class="form-check-input" type="checkbox" id="{{ $name }}" name="{{ $name }}" value="1" @checked(old($name, $checked))>
        <label class="form-check-label" for="{{ $name }}">{{ $label }}</label>
    </div>
    @error($name)<div class="text-danger small">{{ $message }}</div>@enderror
</div>
