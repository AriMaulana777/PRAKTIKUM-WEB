@props(['value' => 0])
<span>{{ rtrim(rtrim(number_format((float) $value, 3, ',', '.'), '0'), ',') }}</span>
