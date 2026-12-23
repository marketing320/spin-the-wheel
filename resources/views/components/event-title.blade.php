@props(['name', 'as' => 'h1', 'max' => '3.5rem', 'min' => '1.25rem'])
{{-- The campaign name set like the poster: last word on a red ribbon. --}}
@php
    $words = preg_split('/\s+/u', trim((string) $name), -1, PREG_SPLIT_NO_EMPTY);
    $ribbon = count($words) > 1 ? array_pop($words) : null;
    $lead = implode(' ', $words);
    $longest = max(array_map('mb_strlen', $words ?: ['']));
    // Up to 16 characters stay on one line; longer names wrap between words.
    $chars = max(6, $longest, min(16, mb_strlen($lead)), (int) ceil(mb_strlen((string) $ribbon) * .8));
@endphp
<{{ $as }} {{ $attributes->merge(['class' => 'event-title font-display']) }} style="--chars: {{ $chars }}; --title-max: {{ $max }}; --title-min: {{ $min }};">
    <span class="sr-only">{{ $name }}</span>
    <span class="event-title-art" aria-hidden="true">
        <svg class="event-title-swoosh" viewBox="0 0 200 60" fill="none"><path d="M6 52C44 8 118-6 172 26" stroke="#e9f3ff" stroke-width="9" stroke-linecap="round"/><path d="M6 52C44 14 116 2 168 30" stroke="#3f97e8" stroke-width="5" stroke-linecap="round"/><path d="m160 40 34 4-12-34Z" fill="#e9f3ff"/></svg>
        <span class="event-title-lead">{{ $lead }}</span>
        @if ($ribbon)<span class="event-title-ribbon"><span>{{ $ribbon }}</span></span>@endif
    </span>
</{{ $as }}>
