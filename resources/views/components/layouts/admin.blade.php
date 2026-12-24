@props(['title' => 'Dashboard'])
@php
    // Fourth element = admin-only. Staff (is_staff, non-admin) only see the
    // items marked false here — matches the route split in routes/admin.php.
    $groups = [
        'Event day' => [
            ['admin.dashboard', 'Dashboard', 'layout-dashboard', false],
            ['admin.redeem', 'Redeem Prize', 'scan-line', false],
            ['admin.stock', 'Stock', 'package', false],
            ['admin.vouchers', 'Prize Codes', 'ticket', false],
            ['admin.spins', 'Spin History', 'history', false],
            ['admin.players', 'Players', 'users', true],
        ],
        'Campaign' => [
            ['admin.campaigns', 'Campaigns', 'target', true],
            ['admin.prizes', 'Prizes', 'gift', true],
            ['admin.wheel', 'Wheel Preview', 'ferris-wheel', true],
            ['admin.play-rules', 'Play Rules', 'repeat', true],
            ['admin.forms', 'Form Builder', 'clipboard-list', true],
            ['admin.geofence', 'Geofence', 'map-pin', true],
        ],
        'Screens' => [
            ['admin.live-view', 'Live View', 'tv', true],
            ['admin.front-view', 'Front View Banner', 'image', true],
        ],
        'System' => [
            ['admin.users', 'Users', 'user-cog', true],
            ['admin.settings', 'Settings', 'settings', true],
        ],
    ];
    $isFullAdmin = (bool) auth('web')->user()?->isAdmin();
    $groups = array_filter(array_map(
        fn ($items) => array_filter($items, fn ($item) => ! $item[3] || $isFullAdmin),
        $groups,
    ));
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} · Admin · {{ config('app.name') }}</title>
    <x-head-fonts />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="admin-surface antialiased">
<div x-data="{ open: false }" class="flex min-h-screen bg-night-900">
    {{-- Sidebar --}}
    <aside :class="open ? 'translate-x-0' : '-translate-x-full'"
           class="fixed inset-y-0 left-0 z-40 flex w-64 -translate-x-full transform flex-col border-r border-gold-700 bg-panel transition-transform lg:translate-x-0">
        <div class="flex h-16 shrink-0 items-center gap-3 px-5 font-display text-base font-bold text-heading">
            <img src="{{ asset('logo.png') }}" alt="{{ config('app.name') }}" class="h-9 w-auto object-contain">
            Admin
        </div>
        <nav class="flex-1 overflow-y-auto px-3 pb-6" aria-label="Admin">
            @foreach ($groups as $group => $items)
                <div class="px-3 pt-4 pb-1.5 text-xs font-bold text-muted">{{ $group }}</div>
                @foreach ($items as [$route, $label, $icon, $adminOnly])
                    <a href="{{ route($route) }}" wire:navigate @if (request()->routeIs($route)) aria-current="page" @endif @class([
                        'mb-1 flex min-h-10 items-center gap-3 rounded-lg border-2 px-3 py-2 text-sm font-bold transition-colors',
                        'border-gold-500 bg-raised text-gold-200' => request()->routeIs($route),
                        'border-transparent text-body hover:bg-raised hover:text-heading' => ! request()->routeIs($route),
                    ])>
                        <i data-lucide="{{ $icon }}" class="h-4 w-4"></i> {{ $label }}
                    </a>
                @endforeach
            @endforeach
        </nav>
    </aside>

    {{-- Backdrop for mobile --}}
    <div x-show="open" @click="open = false" x-cloak class="fixed inset-0 z-30 bg-night-950/70 lg:hidden"></div>

    {{-- Content --}}
    <div class="flex min-w-0 flex-1 flex-col lg:pl-64">
        <header class="sticky top-0 z-20 flex h-16 items-center justify-between gap-3 border-b border-gold-700 bg-panel px-4 sm:px-5">
            <div class="flex min-w-0 items-center gap-2">
                <button @click="open = !open" aria-label="Open menu" :aria-expanded="open" class="-ml-2 grid h-11 w-11 shrink-0 place-items-center text-body lg:hidden"><i data-lucide="menu" class="h-6 w-6"></i></button>
                <h1 class="truncate font-display text-lg font-bold text-heading sm:text-xl">{{ $title }}</h1>
            </div>
            <div class="flex shrink-0 items-center gap-1 text-sm font-bold text-body sm:gap-3">
                <a href="{{ route('home') }}" target="_blank" class="inline-flex h-11 min-w-9 items-center justify-center gap-1.5 hover:text-heading"><i data-lucide="external-link" class="h-4 w-4"></i><span class="sr-only md:not-sr-only">View site</span></a>
                <a href="{{ route('admin.account.password') }}" wire:navigate class="inline-flex h-11 min-w-9 items-center justify-center gap-1.5 hover:text-heading"><i data-lucide="key-round" class="h-4 w-4"></i><span class="sr-only md:not-sr-only">Password</span></a>
                <form method="POST" action="{{ route('admin.logout') }}">
                    @csrf
                    <button class="btn-ghost !px-3 !py-1.5 text-sm whitespace-nowrap">Sign out</button>
                </form>
            </div>
        </header>

        @if (session('status'))
            <div class="mx-5 mt-4 rounded-xl border-2 border-success-line bg-success-soft px-4 py-3 text-sm font-semibold text-success">
                {{ session('status') }}
            </div>
        @endif

        <main class="flex-1 p-4 sm:p-5">
            {{ $slot }}
        </main>
    </div>

    {{-- Global success toasts (fired by Livewire admin actions via `admin-toast`). --}}
    <div x-data="{ toasts: [] }"
         x-on:admin-toast.window="
            const id = (Date.now() + '-' + Math.round(performance.now()));
            toasts.push({ id, msg: ($event.detail && $event.detail.message) || 'Saved.' });
            setTimeout(() => { toasts = toasts.filter((t) => t.id !== id); }, 3500);
         "
         role="status" aria-live="polite"
         class="pointer-events-none fixed right-4 top-4 z-[60] flex w-80 max-w-[calc(100vw-2rem)] flex-col gap-2">
        <template x-for="t in toasts" :key="t.id">
            <div x-transition.opacity
                 class="pointer-events-auto flex items-center gap-2 rounded-xl border-2 border-gold-500 bg-grass-500 px-4 py-3 text-sm font-bold text-ink lift">
                <i data-lucide="check" class="h-5 w-5 shrink-0"></i>
                <span x-text="t.msg"></span>
            </div>
        </template>
    </div>
</div>
<style>[x-cloak]{display:none!important}</style>
<x-lucide-scripts />
</body>
</html>
