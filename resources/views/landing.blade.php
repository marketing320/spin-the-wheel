<x-layouts.app :title="$appName" :jsEntry="['resources/js/app.js', 'resources/js/landing.js']">
    @push('head')
        <link rel="icon" href="{{ asset('favicon.ico') }}">

        <meta name="description" content="{{ $tagline }}">
        <link rel="canonical" href="{{ route('home') }}">

        <meta property="og:type" content="website">
        <meta property="og:site_name" content="{{ $appName }}">
        <meta property="og:title" content="{{ $appName }}">
        <meta property="og:description" content="{{ $tagline }}">
        <meta property="og:url" content="{{ route('home') }}">
        <meta property="og:image" content="{{ asset('favicon.ico') }}">

        <meta name="twitter:card" content="summary">
        <meta name="twitter:title" content="{{ $appName }}">
        <meta name="twitter:description" content="{{ $tagline }}">
        <meta name="twitter:image" content="{{ asset('favicon.ico') }}">
    @endpush

    <div class="w-full">
        @if ($campaign)
            {{-- Hero: the real wheel, with the campaign's own prizes. --}}
            <div class="mx-auto max-w-3xl text-center">
                <span class="pill border-2 border-slate-900 bg-grass-500 font-display uppercase text-slate-900 pixel-shadow">
                    <span class="inline-block h-2 w-2 bg-slate-900"></span> {{ $campaign->isUpcoming() ? 'Starts '.$campaign->starts_at->format('j M') : ($campaign->isPlayable() ? 'Now live' : 'Ended') }}
                </span>

                <div class="mt-5">
                    <x-fit-text as="h1" :text="$campaign->name" max="clamp(1.75rem, 7vw, 3.25rem)" />
                </div>

                <p class="mx-auto mt-3 max-w-xl text-lg font-semibold text-slate-700">{{ $tagline }}</p>
                @if ($campaign->starts_at && $campaign->ends_at)
                    <p class="mt-1 text-base font-bold text-slate-900">{{ $campaign->starts_at->format('j M Y') }} – {{ $campaign->ends_at->format('j M Y') }}</p>
                @endif

                @if ($prizes->isNotEmpty())
                    <div class="relative isolate mx-auto mt-10 aspect-square w-[min(74vw,38vh,24rem)] min-w-56" aria-hidden="true">
                        <div class="absolute left-1/2 top-[-22px] z-30 -translate-x-1/2 border-x-[15px] border-t-[27px] border-x-transparent border-t-cherry-500 drop-shadow-[2px_2px_0_#0f172a]"></div>
                        <div class="animate-wheel-idle absolute inset-[3%] overflow-hidden rounded-full" data-wheel-preview='@json($segments)'></div>
                        <img src="{{ asset('img/ring_frame.png') }}" alt="" draggable="false" class="pixelated pointer-events-none absolute inset-0 z-10 h-full w-full select-none object-contain">
                        <div class="absolute left-1/2 top-1/2 z-20 grid h-[21%] w-[21%] -translate-x-1/2 -translate-y-1/2 place-items-center rounded-full border-[3px] border-slate-900 bg-white">
                            <img src="{{ asset('logo-black.png') }}" alt="" class="w-4/5 object-contain">
                        </div>
                    </div>
                @endif

                <div class="mx-auto mt-7 flex max-w-xs flex-col gap-4 sm:max-w-none sm:flex-row sm:justify-center">
                    @if ($player && $player->hasCompletedForm())
                        <a href="{{ route('spin') }}" class="pressable-control btn-primary animate-pulse-glow !py-4 text-lg"><i data-lucide="ferris-wheel" class="h-5 w-5"></i> Spin now</a>
                    @else
                        <a href="{{ route('player.register') }}" wire:navigate class="pressable-control btn-primary animate-pulse-glow !py-4 text-lg"><i data-lucide="play" class="h-5 w-5"></i> Play now</a>
                    @endif
                    <a href="{{ route('live-view') }}" target="_blank" class="btn-ghost text-sm"><i data-lucide="tv" class="h-5 w-5"></i> Watch live</a>
                </div>
            </div>

            {{-- Prizes --}}
            @if ($prizes->isNotEmpty())
                <div class="mx-auto mt-14 w-full max-w-5xl">
                    <h2 class="mb-1 text-center font-display text-base font-bold leading-relaxed text-slate-900">Prizes up for grabs</h2>

                    <div class="prize-slider">
                        <div class="relative">
                            <div class="prize-swiper swiper !py-6">
                                <div class="swiper-wrapper !items-stretch">
                                    @foreach ($prizes as $prize)
                                        <div class="swiper-slide !h-auto !w-60 sm:!w-72">
                                            <div class="flex h-full flex-col rounded-2xl border-[3px] border-slate-900 bg-white p-5 text-center pixel-shadow">
                                                <div class="mx-auto mb-4 grid h-24 w-24 place-items-center rounded-xl border-2 border-slate-900"
                                                     style="background: {{ $prize->displayColor() }}">
                                                    @if ($prize->imageUrl())
                                                        <img src="{{ $prize->imageUrl() }}" alt="" class="h-20 w-20 rounded-lg object-cover">
                                                    @else
                                                        <i data-lucide="gift" class="h-10 w-10 text-white"></i>
                                                    @endif
                                                </div>
                                                <div class="font-display text-sm font-bold leading-relaxed text-slate-900 [overflow-wrap:anywhere]">{{ $prize->name }}</div>
                                                <div class="mt-2 flex justify-center">
                                                    <x-rarity-badge :rarity="$prize->rarity" />
                                                </div>
                                                @if ($prize->description)
                                                    <p class="mt-3 line-clamp-3 text-sm font-semibold leading-relaxed text-slate-600">{{ $prize->description }}</p>
                                                @endif
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>

                        @if ($prizes->count() > 1)
                            <div class="mt-1 flex items-center justify-center gap-5">
                                <button type="button" class="prize-swiper-prev pressable-control grid h-11 w-11 shrink-0 place-items-center rounded-xl border-[3px] border-slate-900 bg-white pixel-shadow hover:bg-slate-100" aria-label="Previous prize">
                                    <i data-lucide="chevron-left" class="h-5 w-5 text-slate-900"></i>
                                </button>
                                <div class="prize-swiper-pagination !w-auto flex flex-wrap items-center justify-center gap-2"></div>
                                <button type="button" class="prize-swiper-next pressable-control grid h-11 w-11 shrink-0 place-items-center rounded-xl border-[3px] border-slate-900 bg-white pixel-shadow hover:bg-slate-100" aria-label="Next prize">
                                    <i data-lucide="chevron-right" class="h-5 w-5 text-slate-900"></i>
                                </button>
                            </div>
                        @endif
                    </div>
                </div>
            @endif

            {{-- How it works 
            <div class="mx-auto mt-16 max-w-3xl">
                <div class="grid grid-cols-2 gap-4 sm:grid-cols-4">
                    @foreach ([
                        ['Enter email', 'mail', 'bg-cherry-500'],
                        ['Verify code', 'shield-check', 'bg-brand-500'],
                        ['Fill profile', 'clipboard-list', 'bg-grape-500'],
                        ['Spin & win', 'trophy', 'bg-sun-500'],
                    ] as [$step, $icon, $bg])
                        <div class="rounded-2xl border-[3px] border-slate-900 bg-white p-4 text-center pixel-shadow">
                            <div class="mx-auto grid h-11 w-11 place-items-center rounded-lg border-2 border-slate-900 {{ $bg }}">
                                <i data-lucide="{{ $icon }}" class="h-5 w-5 text-white"></i>
                            </div>
                            <div class="mt-3 font-display text-xs font-bold text-slate-900">{{ $step }}</div>
                        </div>
                    @endforeach
                </div>
            </div>--}}
        @else
            <div class="mx-auto max-w-md text-center">
                <div class="mx-auto grid h-20 w-20 place-items-center rounded-2xl border-[3px] border-slate-900 bg-brand-500 pixel-shadow">
                    <i data-lucide="ferris-wheel" class="h-10 w-10 text-white"></i>
                </div>
                <div class="mt-6"><x-fit-text as="h1" :text="$appName" max="1.75rem" /></div>
                <p class="mt-3 font-semibold text-slate-600">There's no active campaign right now. Please check back soon!</p>
            </div>
        @endif
    </div>
</x-layouts.app>
