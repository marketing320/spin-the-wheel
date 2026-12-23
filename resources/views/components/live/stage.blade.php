@props(['segments', 'settings', 'queue', 'campaign' => null])
{{--
    The event-screen stage shared by /live-view, /roadshow-live and /front-view.
    One layout, two shapes, chosen by the screen itself:
      - portrait  (LED panels, 344px single / 688px double): one column.
      - landscape (TV / projector): wheel on the left, details on the right.
    Behaviour and element IDs belong to resources/js/spin/live-view.js.
--}}
@php
    $config = [
        'segments' => $segments,
        'settings' => $settings,
        'queue' => $queue,
        'soundUrl' => asset('sfx/spinning-wheel2.mp3'),
        'routes' => ['active' => route('live-view.active')],
    ];

    // Must cover every LiveViewSettings::CTA_COLORS value.
    $accent = in_array($settings['cta_color'] ?? null, \App\Livewire\Admin\LiveViewSettings::CTA_COLORS, true)
        ? $settings['cta_color']
        : 'sun';
@endphp
<script type="application/json" id="live-config">{!! json_encode($config, JSON_HEX_TAG) !!}</script>

<div id="live-content" class="live-stage flex h-screen w-screen overflow-hidden" style="--accent: var(--color-{{ $accent }}-500)">
    <div class="live-brand flex items-center justify-between">
        <a href="{{ route('home') }}"><img src="{{ asset('logo.png') }}" alt="{{ config('app.name') }}" class="live-logo w-auto object-contain"></a>
        <div class="live-small flex items-center gap-2 font-display font-bold text-white">
            <span class="relative flex h-2.5 w-2.5">
                <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-cherry-400 opacity-75"></span>
                <span class="relative inline-flex h-2.5 w-2.5 rounded-full bg-cherry-400"></span>
            </span>
            LIVE
        </div>
    </div>

    @if ($campaign)
        <div class="live-title text-center"><x-event-title as="div" :name="$campaign->name" max="calc(var(--u) * 4.2)" min="1rem" /></div>
    @endif

    {{-- Idle-only banner; live-view.js toggles it with the idle spin. --}}
    @if ($settings['cta_enabled'] ?? false)
        <div class="live-cta">
            <div id="cta-banner" class="hidden w-full items-center gap-3 rounded-2xl border-2 border-gold-200 p-3 text-ink lift" style="background: var(--accent)">
                <span class="live-cta-icon grid shrink-0 place-items-center rounded-xl bg-night-900">
                    <lord-icon src="https://cdn.lordicon.com/mhnfcfpf.json" trigger="loop" delay="0"
                               colors="primary:#f7d28a,secondary:#d9a552,tertiary:#3f86e6,quaternary:#e3191f"
                               style="width:86%;height:86%"></lord-icon>
                </span>
                <p class="live-cta-text min-w-0 font-display uppercase"><span class="live-cta-lead block italic">Spin &amp; win!</span>Win exclusive prizes!</p>
            </div>
        </div>
    @endif

    <div class="live-now">
        <div id="current-player" class="live-player truncate font-display font-bold text-gold-300"></div>
        <div id="pointer-prize" class="stage-panel flex w-full items-center gap-3 p-3">
            <span id="pointer-prize-chip" class="live-chip p-1.5 flex shrink-0 items-center justify-center overflow-hidden rounded-lg border border-gold-500" style="background:#12357a">
                <img id="pointer-prize-image" src="" alt="" class="hidden h-full w-full object-contain">
                <i id="pointer-prize-icon" data-lucide="gift" class="h-1/2 w-1/2"></i>
            </span>
            <span class="fit-box min-w-0 flex-1"><span id="pointer-prize-name" class="live-prize-name fit-text flex items-center text-white">—</span></span>
        </div>
    </div>

    <x-wheel stage="wheel-stage" pointer="live-wheel-pointer" class="live-wheel" />

    <section class="live-queue stage-panel min-h-0 overflow-hidden" aria-labelledby="queue-heading">
        <div class="flex items-center justify-between gap-3">
            <h2 id="queue-heading" class="live-small font-bold !text-white">Up next</h2>
            <span id="queue-count" class="live-small rounded-lg bg-gold-300 px-2.5 py-1 font-display font-bold text-ink">{{ $queue['count'] }}</span>
        </div>
        {{-- Rows are rendered by live-view.js (initial data is in #live-config). --}}
        <ol id="queue-list" class="live-queue-list mt-3 space-y-2"></ol>
    </section>
</div>

{{ $slot }}

{{-- Winner screen --}}
<div id="prize-reveal" class="win-burst !fixed inset-0 z-40 hidden flex-col items-center justify-center p-[5vmin] text-center" style="--burst-glow: 42vmin">
    <div class="text-gold-foil font-display font-black italic" style="font-size: clamp(2rem, 11vmin, 8rem); line-height: 1.1">WINNER!</div>
    <div id="reveal-player" class="mt-[2vmin] max-w-full truncate font-display font-bold text-white" style="font-size: clamp(.75rem, 2.6vmin, 2rem)"></div>
    <img id="reveal-prize-image" src="" alt="" class="mt-[3vmin] hidden h-[clamp(9rem,36vmin,26rem)] w-[clamp(14rem,60vmin,42rem)] object-contain">
    <div class="fit-box mt-[5vmin]">
        <div id="reveal-prize-name" class="fit-text text-white" style="--fit-max: clamp(2rem, 9vmin, 7rem)">—</div>
    </div>
    <div id="reveal-rarity" class="mt-[4vmin] rounded-xl border-2 border-gold-200 bg-gold-300 px-5 py-2.5 font-display font-bold uppercase text-ink" style="font-size: clamp(.75rem, 2.6vmin, 1.75rem)"></div>
</div>
