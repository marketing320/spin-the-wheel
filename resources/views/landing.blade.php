<x-layouts.app live-fireworks :title="$appName" :jsEntry="['resources/js/app.js', 'resources/js/landing.js']">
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
                <span class="pill mb-5 bg-gold-300 font-display uppercase text-ink">
                    <span class="h-2 w-2 rounded-full bg-cherry-600"></span> {{ $campaign->isUpcoming() ? 'Starts '.$campaign->starts_at->format('j M') : ($campaign->isPlayable() ? 'Now live' : 'Ended') }}
                </span>

                <x-event-title :name="$campaign->name" max="clamp(2.5rem, 11vw, 5rem)" />

                <p class="mx-auto mt-3 max-w-xl text-lg font-semibold text-body">{{ $tagline }}</p>
                @if ($campaign->starts_at && $campaign->ends_at)
                    <p class="plaque mt-5"><i data-lucide="calendar-days" class="h-5 w-5 shrink-0 text-gold-300"></i> {{ $campaign->starts_at->format('j M Y') }} – {{ $campaign->ends_at->format('j M Y') }}</p>
                @endif

                @if ($prizes->isNotEmpty())
                    <x-wheel :preview="$segments" turning class="mx-auto mt-10 w-[min(84vw,46vh,30rem)] min-w-64" />
                @endif

                <div class="relative mx-auto mt-16 flex max-w-xs flex-col gap-4 sm:max-w-none sm:flex-row sm:justify-center">
                    @if ($player && $player->hasCompletedForm())
                        <a href="{{ route('spin') }}" class="pressable-control btn-primary animate-pulse-glow !px-9 !py-4 text-xl"><i data-lucide="ferris-wheel" class="h-5 w-5"></i> Spin now</a>
                    @else
                        <a href="{{ route('player.register') }}" wire:navigate class="pressable-control btn-primary animate-pulse-glow !px-9 !py-4 text-xl"><i data-lucide="play" class="h-5 w-5"></i> Play now</a>
                    @endif
                    <a href="{{ route('live-view') }}" target="_blank" class="btn-ghost text-sm"><i data-lucide="tv" class="h-5 w-5"></i> Watch live</a>
                </div>
            </div>

            {{-- Prizes --}}
            @if ($prizes->isNotEmpty())
                <div class="mx-auto mt-14 w-full max-w-5xl">
                    <h2 class="mb-1 text-center text-2xl italic sm:text-3xl">Prizes up for grabs</h2>

                    <div class="prize-slider">
                        <div class="relative">
                            <div class="prize-swiper swiper !py-6">
                                <div class="swiper-wrapper !items-stretch">
                                    @foreach ($prizes as $prize)
                                        <div class="swiper-slide !h-auto !w-60 sm:!w-72">
                                            <div class="card flex h-full flex-col !p-5 text-center">
                                                <img src="{{ $prize->pictureUrl() }}" alt="" class="mx-auto mb-4 h-28 w-44 object-contain">
                                                <div class="font-display text-lg font-bold leading-snug text-heading [overflow-wrap:anywhere]">{{ $prize->name }}</div>
                                                <div class="mt-2 flex justify-center">
                                                    <x-rarity-badge :rarity="$prize->rarity" />
                                                </div>
                                                @if ($prize->description)
                                                    <p class="mt-3 line-clamp-3 text-sm font-semibold leading-relaxed text-muted">{{ $prize->description }}</p>
                                                @endif
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>

                        @if ($prizes->count() > 1)
                            <div class="mt-1 flex items-center justify-center gap-5">
                                <button type="button" class="prize-swiper-prev pressable-control grid h-11 w-11 shrink-0 place-items-center rounded-xl border-2 border-gold-500 bg-panel lift hover:bg-raised" aria-label="Previous prize">
                                    <i data-lucide="chevron-left" class="h-5 w-5 text-heading"></i>
                                </button>
                                <div class="prize-swiper-pagination !w-auto flex flex-wrap items-center justify-center gap-2"></div>
                                <button type="button" class="prize-swiper-next pressable-control grid h-11 w-11 shrink-0 place-items-center rounded-xl border-2 border-gold-500 bg-panel lift hover:bg-raised" aria-label="Next prize">
                                    <i data-lucide="chevron-right" class="h-5 w-5 text-heading"></i>
                                </button>
                            </div>
                        @endif
                    </div>
                </div>
            @endif
        @else
            <div class="mx-auto max-w-md text-center">
                <div class="mx-auto grid h-20 w-20 place-items-center rounded-2xl border-2 border-gold-500 bg-brand-500 lift">
                    <i data-lucide="ferris-wheel" class="h-10 w-10 text-white"></i>
                </div>
                <div class="mt-6"><x-fit-text as="h1" :text="$appName" max="1.75rem" /></div>
                <p class="mt-3 font-semibold text-muted">There's no active campaign right now. Please check back soon!</p>
            </div>
        @endif
    </div>
</x-layouts.app>
