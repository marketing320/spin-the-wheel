@props(['title' => null, 'jsEntry' => null, 'liveFireworks' => false])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? config('app.name') }}</title>
    <meta name="theme-color" content="#0a1430">
    <x-head-fonts />
    {{-- Livewire only auto-injects its JS (which bundles Alpine) on pages
         that render an actual Livewire component. Several pages under this
         layout (landing, /spin, /result) are plain controllers with no
         Livewire component, so without this explicit directive, Alpine
         never loads there and any x-data/@click/x-show markup is inert. --}}
    @livewireStyles
    <script src="{{ asset('js/confettea.min.js') }}?v={{ @filemtime(public_path('js/confettea.min.js')) ?: '1' }}"></script>
    @vite(array_merge(['resources/css/app.css'], (array) ($jsEntry ?? 'resources/js/app.js')))
    @stack('head')
    <style>[x-cloak]{display:none!important}</style>
</head>
<body class="player-surface antialiased" x-data="{ mobileNavOpen: false }">
    <x-fireworks :live="$liveFireworks" />
    <div class="relative flex min-h-screen flex-col overflow-x-clip">
        <header class="mx-auto flex w-full max-w-5xl items-center justify-between px-4 py-4 sm:px-5 sm:py-5">
            <a href="{{ route('home') }}" class="group flex origin-left items-center transition-transform duration-150 ease-[cubic-bezier(.34,1.56,.64,1)] active:translate-x-0.5 active:translate-y-0.5 active:scale-[0.98]">
                <img src="{{ asset('logo.png') }}" alt="{{ config('app.name') }}" class="h-10 w-auto object-contain">
            </a>

            {{-- Desktop nav — unchanged inline links. --}}
            <nav class="hidden items-center gap-2 text-sm sm:flex">
                @auth('player')
                    <a href="{{ route('player.prizes') }}" wire:navigate class="btn-ghost !px-3 !py-2 text-xs">
                        <i data-lucide="gift" class="h-4 w-4"></i> My Prizes
                    </a>
                    <form method="POST" action="{{ route('player.logout') }}">
                        @csrf
                        <button type="submit" class="btn-ghost !px-3 !py-2 text-xs"><i data-lucide="log-out" class="h-4 w-4"></i>Logout</button>
                    </form>
                @endauth
            </nav>

            {{-- Mobile hamburger trigger — opens the right-side drawer below. --}}
            @auth('player')
                <button type="button" @click="mobileNavOpen = true" class="btn-ghost !p-2.5 sm:hidden" aria-label="Open menu" :aria-expanded="mobileNavOpen">
                    <i data-lucide="menu" class="h-5 w-5"></i>
                </button>
            @endauth
        </header>

        <main class="mx-auto flex w-full max-w-5xl flex-1 flex-col items-center px-3 pt-2 pb-6 sm:justify-center sm:px-5 sm:py-6">
            {{ $slot }}
        </main>

        <footer class="mx-auto w-full max-w-5xl px-4 py-4 text-center text-xs text-muted sm:px-5 sm:py-6">
            &copy; {{ date('Y') }} {{ config('app.name') }}
        </footer>
    </div>

    {{-- Mobile nav drawer (My Prizes / Logout), slides in from the right. --}}
    @auth('player')
        <div x-show="mobileNavOpen" x-cloak x-transition.opacity
             @click="mobileNavOpen = false"
             class="fixed inset-0 z-40 bg-night-950/70 sm:hidden"></div>

        <aside x-show="mobileNavOpen" x-cloak
               x-transition:enter="transition-transform duration-200 ease-out" x-transition:enter-start="translate-x-full" x-transition:enter-end="translate-x-0"
               x-transition:leave="transition-transform duration-150 ease-in" x-transition:leave-start="translate-x-0" x-transition:leave-end="translate-x-full"
               @keydown.escape.window="mobileNavOpen = false"
               aria-label="Menu"
               class="fixed inset-y-0 right-0 z-50 w-72 max-w-[85vw] border-l-2 border-gold-500 bg-panel p-5 sm:hidden">
            <div class="flex items-center justify-between">
                <span class="font-display text-lg font-bold text-heading">Menu</span>
                <button type="button" @click="mobileNavOpen = false" aria-label="Close menu" class="-mr-2 grid h-11 w-11 place-items-center text-body hover:text-heading">
                    <i data-lucide="x" class="h-5 w-5"></i>
                </button>
            </div>
            <nav class="mt-5 flex flex-col gap-4">
                <a href="{{ route('player.prizes') }}" wire:navigate @click="mobileNavOpen = false" class="btn-ghost w-full justify-start !py-2.5 text-sm">
                    <i data-lucide="gift" class="h-4 w-4"></i> My Prizes
                </a>
                <form method="POST" action="{{ route('player.logout') }}" class="w-full">
                    @csrf
                    <button type="submit" class="btn-ghost w-full justify-start !py-2.5 text-sm"><i data-lucide="log-out" class="h-4 w-4"></i> Logout</button>
                </form>
            </nav>
        </aside>
    @endauth

    <x-lucide-scripts />
    @stack('scripts')
    @livewireScripts
</body>
</html>
