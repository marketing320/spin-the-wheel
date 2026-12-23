<div>
    <x-admin.page-header title="Wheel Preview" subtitle="The wheel as players and event screens see it. Names, colours and slots come from your prizes.">
        @if ($campaign)
            <a href="{{ route('admin.prizes') }}" wire:navigate class="btn-primary !py-2 text-sm"><i data-lucide="gift" class="h-4 w-4"></i> Edit prizes</a>
        @endif
    </x-admin.page-header>

    @if (! $campaign)
        <div class="glass px-6 py-10 text-center">
            <i data-lucide="ferris-wheel" class="mx-auto h-8 w-8 text-muted"></i>
            <p class="mt-3 text-body">No active campaign yet. Activate a campaign to see its wheel.</p>
            <a href="{{ route('admin.campaigns') }}" wire:navigate class="btn-primary mt-4 !py-2 text-sm">Go to campaigns</a>
        </div>
    @elseif ($segments->isEmpty())
        <div class="glass px-6 py-10 text-center">
            <i data-lucide="gift" class="mx-auto h-8 w-8 text-muted"></i>
            <p class="mt-3 text-body">“{{ $campaign->name }}” has no active prizes, so the wheel is empty.</p>
            <a href="{{ route('admin.prizes') }}" wire:navigate class="btn-primary mt-4 !py-2 text-sm">Add prizes</a>
        </div>
    @else
        <div class="grid gap-5 lg:grid-cols-[minmax(0,30rem)_minmax(0,1fr)]">
            <div class="glass grid place-items-center overflow-hidden p-6 pt-10 pb-16">
                <x-wheel :preview="$segments->map(fn ($s) => Arr::only($s, ['label', 'color', 'image']))->values()" role="img" aria-label="Preview of the prize wheel for {{ $campaign->name }}" class="w-full max-w-md" />
            </div>

            <div class="glass p-5">
                <h2 class="text-lg font-bold">On the wheel</h2>
                <p class="mt-2 text-sm text-muted">
                    {{ $segments->count() }} {{ Str::plural('slot', $segments->count()) }}, {{ $prizeSlots->count() }} {{ Str::plural('prize', $prizeSlots->count()) }}.
                    Each spin lasts {{ rtrim(rtrim(number_format($durationSeconds, 1), '0'), '.') }} seconds
                    (<a href="{{ route('admin.settings') }}" wire:navigate class="font-bold text-info underline">change in Settings</a>).
                </p>
                <ul class="mt-4 divide-y divide-line">
                    @foreach ($prizeSlots as $group)
                        <li class="flex items-center gap-3 py-3 text-sm">
                            <img src="{{ $group[0]['image'] }}" alt="" class="h-9 w-14 shrink-0 object-contain">
                            <span class="min-w-0 flex-1 font-bold text-heading">{{ $group[0]['label'] }}</span>
                            <span class="text-muted">{{ $group->count() }} {{ Str::plural('slot', $group->count()) }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
        @vite(['resources/js/admin/wheel-preview.js'])
    @endif
</div>
