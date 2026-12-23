@props(['segments', 'settings', 'queue'])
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
        <a href="{{ route('home') }}" class="flex items-center rounded-lg bg-white px-3 py-2">
            <img src="{{ asset('logo-black.png') }}" alt="{{ config('app.name') }}" class="live-logo w-auto object-contain">
        </a>
        <div class="live-small flex items-center gap-2 font-display font-bold text-white">
            <span class="relative flex h-2.5 w-2.5">
                <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-cherry-400 opacity-75"></span>
                <span class="relative inline-flex h-2.5 w-2.5 rounded-full bg-cherry-400"></span>
            </span>
            LIVE
        </div>
    </div>

    {{-- Idle-only banner; live-view.js toggles it with the idle spin. --}}
    @if ($settings['cta_enabled'] ?? false)
        <div class="live-cta">
            <div id="cta-banner" class="hidden w-full items-center gap-3 rounded-2xl border-[3px] border-slate-900 p-3 text-slate-900" style="background: var(--accent)">
                <span class="live-cta-icon grid shrink-0 place-items-center rounded-xl border-[3px] border-slate-900 bg-white">
                    <lord-icon src="https://cdn.lordicon.com/mhnfcfpf.json" trigger="loop" delay="0"
                               colors="primary:#aa59d9,secondary:#ffd646,tertiary:#0e75bc,quaternary:#eb242a"
                               style="width:86%;height:86%"></lord-icon>
                </span>
                <p class="live-cta-text min-w-0 font-display font-bold uppercase">Spin &amp; win!<br>Win exclusive prizes worth up to RM200!</p>
            </div>
        </div>
    @endif

    <div class="live-now">
        <div id="current-player" class="live-player truncate font-display font-bold text-sun-500"></div>
        <div id="pointer-prize" class="stage-panel flex w-full items-center gap-3 p-3">
            <span id="pointer-prize-chip" class="live-chip grid shrink-0 place-items-center overflow-hidden rounded-xl border-[3px] border-white" style="background:#0e75bc">
                <img id="pointer-prize-image" src="" alt="" class="hidden h-full w-full object-cover">
                <i id="pointer-prize-icon" data-lucide="gift" class="h-1/2 w-1/2"></i>
            </span>
            <span class="fit-box min-w-0 flex-1"><span id="pointer-prize-name" class="live-prize-name fit-text flex items-center text-white">—</span></span>
        </div>
    </div>

    <div class="live-wheel relative isolate aspect-square">
        <div id="live-wheel-pointer" class="absolute left-1/2 top-[-28.3px] z-30 -translate-x-1/2 origin-top landscape:top-[-38.3px]">
            <div class="border-x-[17px] border-t-[34px] border-x-transparent border-t-sun-500 drop-shadow-[0_3px_0_#0f172a] landscape:border-x-[24px] landscape:border-t-[48px]"></div>
        </div>
        <div id="wheel-stage" class="absolute inset-0 z-0 overflow-hidden rounded-full"></div>
        <img src="{{ asset('img/ring_frame.png') }}" alt="" aria-hidden="true" draggable="false"
             class="pointer-events-none absolute inset-0 z-10 h-full w-full select-none object-contain pixelated">
        <div class="pointer-events-none absolute left-1/2 top-1/2 z-20 grid h-[21%] w-[21%] -translate-x-1/2 -translate-y-1/2 place-items-center rounded-full border-4 border-slate-900 bg-white">
            <img src="{{ asset('logo-black.png') }}" alt="" class="w-4/5 object-contain">
        </div>
    </div>

    <section class="live-queue stage-panel min-h-0 overflow-hidden" aria-labelledby="queue-heading">
        <div class="flex items-center justify-between gap-3">
            <h2 id="queue-heading" class="live-small font-bold !text-white">Up next</h2>
            <span id="queue-count" class="live-small rounded-lg bg-sun-500 px-2.5 py-1 font-display font-bold text-slate-900">{{ $queue['count'] }}</span>
        </div>
        {{-- Rows are rendered by live-view.js (initial data is in #live-config). --}}
        <ol id="queue-list" class="live-queue-list mt-3 space-y-2"></ol>
    </section>
</div>

{{ $slot }}

{{-- Winner screen --}}
<div id="prize-reveal" class="win-burst !fixed inset-0 z-40 hidden flex-col items-center justify-center p-[5vmin] text-center" style="--burst-a: var(--color-cherry-500); --burst-b: #d41b21">
    <div class="font-display font-bold text-sun-500 [text-shadow:.12em_.12em_0_var(--color-ink)]" style="font-size: clamp(1.5rem, 7vmin, 5rem)">WINNER!</div>
    <div id="reveal-player" class="mt-[2vmin] max-w-full truncate font-display font-bold text-white" style="font-size: clamp(.75rem, 2.6vmin, 2rem)"></div>
    <img id="reveal-prize-image" src="" alt="" class="mt-[4vmin] hidden h-[clamp(9rem,34vmin,24rem)] w-[clamp(9rem,34vmin,24rem)] rounded-3xl border-[6px] border-slate-900 bg-white object-contain shadow-[10px_10px_0_0_#0f172a]">
    <div class="fit-box mt-[5vmin]">
        <div id="reveal-prize-name" class="fit-text text-white [text-shadow:.08em_.08em_0_var(--color-ink)]" style="--fit-max: clamp(2rem, 9vmin, 6rem)">—</div>
    </div>
    <div id="reveal-rarity" class="mt-[4vmin] rounded-xl border-[3px] border-slate-900 bg-sun-500 px-5 py-2.5 font-display font-bold uppercase text-slate-900" style="font-size: clamp(.75rem, 2.6vmin, 1.75rem)"></div>
</div>
