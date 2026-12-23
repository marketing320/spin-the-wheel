@props(['text' => '', 'as' => 'div', 'max' => '2.25rem', 'min' => '.75rem'])
{{-- Pixel heading that scales down so its longest word always fits. --}}
@php
    $chars = max(4, (int) collect(preg_split('/\s+/u', trim((string) $text)))->map(fn ($word) => mb_strlen($word))->max());
@endphp
<div class="fit-box">
    <{{ $as }} {{ $attributes->merge(['class' => 'fit-text font-bold']) }} style="--chars: {{ $chars }}; --fit-max: {{ $max }}; --fit-min: {{ $min }};">{{ $text }}</{{ $as }}>
</div>
