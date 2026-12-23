@props(['rarity' => 'common'])
@php
    $styles = [
        'common' => 'bg-raised text-body ring-line',
        'uncommon' => 'bg-success-soft text-success ring-success-line',
        'rare' => 'bg-info-soft text-info ring-info-line',
        'epic' => 'bg-epic-soft text-epic ring-epic-line',
        'legendary' => 'bg-warn-soft text-warn ring-warn-line',
    ];
    $cls = $styles[$rarity] ?? $styles['common'];
@endphp
<span {{ $attributes->merge(['class' => "pill font-display uppercase ring-1 $cls"]) }}>{{ ucfirst($rarity) }}</span>
