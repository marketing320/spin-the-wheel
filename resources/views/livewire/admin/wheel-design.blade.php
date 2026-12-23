<div>
    <x-admin.page-header title="Wheel Preview" subtitle="The wheel as players and event screens see it. Names, colours and slots come from your prizes.">
        @if ($campaign)
            <a href="{{ route('admin.prizes') }}" wire:navigate class="btn-primary !py-2 text-sm"><i data-lucide="gift" class="h-4 w-4"></i> Edit prizes</a>
        @endif
    </x-admin.page-header>

    @if (! $campaign)
        <div class="glass px-6 py-10 text-center">
            <i data-lucide="ferris-wheel" class="mx-auto h-8 w-8 text-slate-600"></i>
            <p class="mt-3 text-slate-700">No active campaign yet. Activate a campaign to see its wheel.</p>
            <a href="{{ route('admin.campaigns') }}" wire:navigate class="btn-primary mt-4 !py-2 text-sm">Go to campaigns</a>
        </div>
    @elseif ($segments->isEmpty())
        <div class="glass px-6 py-10 text-center">
            <i data-lucide="gift" class="mx-auto h-8 w-8 text-slate-600"></i>
            <p class="mt-3 text-slate-700">“{{ $campaign->name }}” has no active prizes, so the wheel is empty.</p>
            <a href="{{ route('admin.prizes') }}" wire:navigate class="btn-primary mt-4 !py-2 text-sm">Add prizes</a>
        </div>
    @else
        <div class="grid gap-5 lg:grid-cols-[minmax(0,30rem)_minmax(0,1fr)]">
            <div class="glass grid place-items-center p-6 pt-12">
                <div class="relative isolate aspect-square w-full max-w-md" role="img" aria-label="Preview of the prize wheel for {{ $campaign->name }}">
                    <div class="absolute left-1/2 top-[-26px] z-30 -translate-x-1/2 border-x-[18px] border-t-[32px] border-x-transparent border-t-cherry-500"></div>
                    <div wire:ignore class="absolute inset-[3%] overflow-hidden rounded-full" data-wheel-preview='@json($segments->map(fn ($s) => ['label' => $s['label'], 'color' => $s['color']])->values())'></div>
                    <img src="{{ asset('img/ring_frame.png') }}" alt="" class="pixelated pointer-events-none absolute inset-0 z-10 h-full w-full object-contain">
                    <div class="absolute left-1/2 top-1/2 z-20 grid h-[21%] w-[21%] -translate-x-1/2 -translate-y-1/2 place-items-center rounded-full border-[3px] border-slate-900 bg-white">
                        <img src="{{ asset('logo-black.png') }}" alt="" class="w-4/5 object-contain">
                    </div>
                </div>
            </div>

            <div class="glass p-5">
                <h2 class="text-sm font-bold">On the wheel</h2>
                <p class="mt-2 text-sm text-slate-600">
                    {{ $segments->count() }} {{ Str::plural('slot', $segments->count()) }}, {{ $prizeSlots->count() }} {{ Str::plural('prize', $prizeSlots->count()) }}.
                    Each spin lasts {{ rtrim(rtrim(number_format($durationSeconds, 1), '0'), '.') }} seconds
                    (<a href="{{ route('admin.settings') }}" wire:navigate class="font-bold text-brand-700 underline">change in Settings</a>).
                </p>
                <ul class="mt-4 divide-y divide-slate-200">
                    @foreach ($prizeSlots as $group)
                        <li class="flex items-center gap-3 py-3 text-sm">
                            <span class="h-7 w-7 shrink-0 rounded-md border-2 border-slate-900" style="background: {{ $group[0]['color'] }}"></span>
                            <span class="min-w-0 flex-1 font-bold text-slate-900">{{ $group[0]['label'] }}</span>
                            <span class="text-slate-600">{{ $group->count() }} {{ Str::plural('slot', $group->count()) }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
        @vite(['resources/js/admin/wheel-preview.js'])
    @endif
</div>
