@props(['pointer' => null, 'stage' => null, 'preview' => null, 'turning' => false])
{{--
    The prize wheel: a turning face under a fixed gold rim, pointer and hub.
      stage / pointer  element IDs that the spin scripts drive (3D wheel)
      preview          segments, for a light 2D face (landing page, admin)
      turning          keep that 2D face slowly turning
--}}
<div {{ $attributes->merge(['class' => 'wheel relative isolate aspect-square']) }}>
    <img src="{{ asset('img/wheel-podium.svg') }}" alt="" aria-hidden="true" draggable="false" class="wheel-podium">
    @if ($preview !== null)
        <div wire:ignore @class(['wheel-face', 'animate-wheel-idle' => $turning]) data-wheel-preview='@json($preview)'></div>
    @else
        <div id="{{ $stage }}" class="wheel-face"></div>
    @endif
    <img src="{{ asset('img/wheel-frame.svg') }}" alt="" aria-hidden="true" draggable="false" class="wheel-frame">
    <img src="{{ asset('img/wheel-hub.svg') }}" alt="" aria-hidden="true" draggable="false" class="wheel-hub">
    <img @if ($pointer) id="{{ $pointer }}" @endif src="{{ asset('img/wheel-pointer.svg') }}" alt="" aria-hidden="true" draggable="false" class="wheel-pointer">
</div>
