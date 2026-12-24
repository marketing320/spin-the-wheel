<x-layouts.app title="Spin the Wheel" js-entry="resources/js/spin/spin-page.js">
    @php
        $config = [
            'csrf' => csrf_token(),
            'segments' => $segments,
            'geofenceEnabled' => $geofenceEnabled,
            'eligibility' => $eligibility,
            'spinInProgress' => $spinInProgress,
            'queue' => $queue,
            'soundUrl' => asset('sfx/spinning-wheel2.mp3'),
            'routes' => [
                'eligibility' => route('spin.eligibility'),
                'geofence' => route('spin.geofence'),
                'queue' => route('spin.queue'),
                'start' => route('spin.start'),
                'active' => route('spin.active'),
                'complete' => route('spin.complete', ['spin' => 'SPIN_ID']),
                'result' => url('/result/SPIN_ID'),
                'form' => route('player.form'),
            ],
        ];
    @endphp

    <script type="application/json" id="spin-config">{!! json_encode($config) !!}</script>

    <div class="flex w-full max-w-lg flex-col items-center" data-spin-root>
        {{-- Status banner --}}
        <div id="status-banner" class="mb-3 w-full text-center">
            @unless ($eligibility['eligible'])
                <div class="notice-warn">
                    {{ $eligibility['message'] }}
                    @if ($eligibility['reason'] === 'invoice_required')
                        <a href="{{ route('player.form') }}" class="btn-primary mt-3 w-full">Enter invoice number</a>
                    @endif
                </div>
            @endunless
        </div>

        {{-- Live prize display — updates to whatever is under the pointer --}}
        <div id="pointer-prize" class="stage-panel flex w-full max-w-sm items-center gap-3 px-4 py-3">
            <span id="pointer-prize-chip" class="h-14 w-[4.5rem] p-1 flex shrink-0 items-center justify-center overflow-hidden rounded-lg border border-gold-500" style="background:#12357a">
                <img id="pointer-prize-image" src="" alt="" class="hidden h-full w-full object-contain">
                <i id="pointer-prize-icon" data-lucide="gift" class="h-6 w-6"></i>
            </span>
            <span class="fit-box min-w-0 flex-1"><span id="pointer-prize-name" class="fit-text flex min-h-[2.4em] items-center text-heading" style="--fit-max:1.375rem">—</span></span>
        </div>

        {{-- Wheel stage — dominant, near full-width on mobile --}}
        <x-wheel stage="wheel-stage" pointer="wheel-pointer" class="mx-auto mt-9 w-[min(92vw,34rem)]" />

        {{-- Spin button --}}
        <button id="spin-button"
                class="pressable-control btn-primary relative mt-14 w-full !py-5 text-2xl @if ($eligibility['eligible'] && ! $spinInProgress) animate-pulse-glow @endif"
                @unless ($eligibility['eligible']) disabled @endunless>
            {{-- .hidden is toggled on the outer span; keep display utilities off it. --}}
            <span data-label-idle><span class="inline-flex items-center gap-2"><i data-lucide="sparkles" class="h-6 w-6"></i> <span data-label-idle-text>SPIN!</span></span></span>
            <span data-label-spinning class="hidden">Spinning…</span>
        </button>

        <p id="spin-hint" class="mt-3 min-h-6 text-center text-base font-bold text-body">
            @if ($queue['queued'])
                There are {{ $queue['ahead'] }} people in front of you. Please wait…
            @elseif ($spinInProgress)
                Another player is spinning…
            @endif
        </p>
    </div>

    {{-- Location verification modal — shown immediately when the active
         campaign requires geofencing and dismissed only after a server-side
         geofence check passes. --}}
    <div id="location-modal"
         role="dialog"
         aria-modal="true"
         aria-labelledby="location-modal-title"
         aria-describedby="location-modal-message"
         aria-hidden="{{ $geofenceEnabled ? 'false' : 'true' }}"
         class="fixed inset-0 z-[70] {{ $geofenceEnabled ? 'flex' : 'hidden' }} items-center justify-center bg-night-950/75 p-5 backdrop-blur-sm">
        <div class="card w-full max-w-sm text-center" tabindex="-1">
            <div class="relative mx-auto h-40 w-36" aria-hidden="true">
                <div class="animate-location-pointer absolute inset-x-0 top-0 flex justify-center">
                    <img src="{{ asset('img/map-pin.svg') }}" alt="" class="h-32 w-auto object-contain">
                </div>
                <div class="animate-location-shadow absolute bottom-2 left-1/2 h-2 w-16 -translate-x-1/2 rounded-full bg-night-950/60"></div>
            </div>

            <div id="location-modal-title" class="mt-2 font-display text-xl font-bold text-heading">Verifying your location</div>
            <p id="location-modal-message" class="mt-3 text-base text-body">Please allow location access while we confirm that you’re at the event.</p>

            <div class="mt-5 flex items-end justify-center gap-2" aria-hidden="true">
                <span class="location-loading-dot h-2.5 w-2.5 rounded-full bg-gold-300"></span>
                <span class="location-loading-dot h-2.5 w-2.5 rounded-full bg-gold-300"></span>
                <span class="location-loading-dot h-2.5 w-2.5 rounded-full bg-gold-300"></span>
            </div>
            <span class="sr-only" role="status" aria-live="polite">Checking your current location.</span>
        </div>
    </div>

    {{-- Reusable runtime error modal. Expected eligibility verdicts continue
         to use the status banner above the wheel. --}}
    <div id="error-modal"
         role="dialog"
         aria-modal="true"
         aria-labelledby="error-modal-title"
         aria-describedby="error-modal-message"
         aria-hidden="true"
         class="fixed inset-0 z-[80] hidden items-center justify-center bg-night-950/75 p-5 backdrop-blur-sm">
        <div class="card w-full max-w-sm text-center" tabindex="-1">
            <span class="mx-auto grid h-14 w-14 place-items-center rounded-full border-2 border-gold-500 bg-danger-soft text-danger lift">
                <i data-lucide="triangle-alert" class="h-7 w-7"></i>
            </span>
            <div id="error-modal-title" class="mt-5 font-display text-xl font-bold text-heading">Something went wrong</div>
            <p id="error-modal-message" class="mt-3 text-base leading-relaxed text-body">Please try again.</p>
            <div class="mt-6 grid grid-cols-2 gap-3">
                <button id="error-modal-close" type="button" class="btn-ghost w-full !px-3">Close</button>
                <button id="error-modal-retry" type="button" class="btn-primary w-full !px-3">
                    <i data-lucide="rotate-cw" class="h-4 w-4"></i>
                    Try Again
                </button>
            </div>
        </div>
    </div>

    {{-- Result modal --}}
    <div id="result-modal" role="dialog" aria-modal="true" aria-labelledby="result-prize-name" class="fixed inset-0 z-50 hidden items-start justify-center overflow-y-auto bg-night-950/80 p-4 sm:items-center">
        <div class="card my-auto w-full max-w-sm overflow-hidden !p-0 text-center">
            <div class="win-burst border-b-2 border-gold-500 px-5 pt-5 pb-6">
                <div class="text-gold-foil font-display text-3xl font-black italic">You won!</div>
                <span class="mx-auto mt-4 flex h-32 w-48 items-center justify-center text-gold-300">
                    <img id="result-prize-image" src="" alt="" class="hidden h-full w-full object-contain">
                    <i id="result-prize-icon" data-lucide="gift" class="h-14 w-14"></i>
                </span>
            </div>
            <div class="p-5">
                <div class="fit-box"><div id="result-prize-name" class="fit-text font-bold text-heading" style="--fit-max:1.75rem">—</div></div>
                <div id="result-rarity" class="mt-3 flex justify-center"></div>
                <p id="result-message" class="mt-3 text-base text-body"></p>

                {{-- The one-time code: scannable + a live countdown to expiry. --}}
                <div id="result-voucher" class="ticket mt-4 hidden">
                    <img id="result-voucher-qr" src="" alt="QR code for your prize" class="mx-auto h-40 w-40 rounded-lg bg-white p-2">
                    <img id="result-voucher-barcode" src="" alt="Barcode for your prize" class="mx-auto mt-3 h-18 w-full max-w-72 rounded-lg bg-white px-5 py-2">
                    <div id="result-voucher-code" class="mt-3 font-display text-lg font-bold tracking-wider text-heading">—</div>
                    <p class="mt-2 text-sm font-bold text-body">Show this to staff to get your prize.</p>
                    <div class="mt-3 text-xs font-bold text-muted">Expires in</div>
                    <div id="result-voucher-countdown" class="mt-1 font-display text-2xl font-bold tabular-nums text-gold-300">00:00:00</div>
                </div>

                <a id="result-link" href="#" class="btn-primary mt-5 w-full">View prize <i data-lucide="arrow-right" class="h-4 w-4"></i></a>
            </div>
        </div>
    </div>

    {{-- Queue modal — shown while queued and it isn't the player's turn yet,
         so the disabled Spin button + small hint text below it aren't the
         only signal that something happened. Stays open (no close button)
         until it becomes their turn. --}}
    <div id="queue-modal" role="dialog" aria-modal="true" aria-labelledby="queue-modal-title" class="fixed inset-0 z-50 hidden items-center justify-center bg-night-950/80 p-5">
        <div class="card w-full max-w-sm text-center">
            <i data-lucide="loader-2" class="mx-auto h-10 w-10 animate-spin text-gold-300"></i>
            <div id="queue-modal-title" class="mt-4 font-display text-xl font-bold leading-snug text-heading">You're in the queue!</div>
            <p class="mt-2 text-base text-body">Only one player can spin the wheel at a time, so we've saved your place in line.</p>
            <div id="queue-modal-position" role="status" class="mt-4 rounded-xl border-2 border-info-line bg-info-soft px-4 py-3 font-display text-lg font-bold text-info">—</div>
            <p class="mt-3 text-sm text-muted">This page updates automatically — no need to refresh.</p>
        </div>
    </div>

    {{-- Turn modal — announces it's the player's turn, since they may have
         looked away while queued. Requires a tap to dismiss before the Spin
         button underneath becomes reachable. --}}
    <div id="turn-modal" role="dialog" aria-modal="true" aria-labelledby="turn-modal-title" class="fixed inset-0 z-50 hidden items-center justify-center bg-night-950/80 p-5">
        <div class="card w-full max-w-sm text-center">
            <i data-lucide="sparkles" class="mx-auto h-10 w-10 text-gold-300"></i>
            <div id="turn-modal-title" class="mt-4 font-display text-xl font-bold leading-snug text-heading">It's your turn!</div>
            <p class="mt-2 text-base text-body">Tap below, then hit SPIN to try your luck.</p>
            <button id="turn-modal-dismiss" type="button" class="btn-primary mt-5 w-full">Let's go!</button>
        </div>
    </div>
</x-layouts.app>
