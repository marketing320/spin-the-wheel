<div class="space-y-6">
    @if (! $campaign)
        <div class="rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-800">
            No active campaign. <a href="{{ route('admin.campaigns') }}" class="font-semibold underline">Create or activate one <i data-lucide="arrow-right" class="inline h-4 w-4"></i></a>
        </div>
    @endif

    {{-- Stat cards --}}
    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        @foreach ([
            ['Registered players', $totalPlayers, 'users', 'bg-brand-500 text-white'],
            ['Verified players', $verifiedPlayers, 'badge-check', 'bg-grass-500 text-slate-900'],
            ['Total spins', $totalSpins, 'ferris-wheel', 'bg-cherry-500 text-white'],
            ['Prizes won', $totalWins, 'trophy', 'bg-sun-500 text-slate-900'],
        ] as [$label, $value, $icon, $chip])
            <div class="rounded-2xl border-[3px] border-slate-900 bg-white p-4 pixel-shadow sm:p-5">
                <span class="grid h-10 w-10 place-items-center rounded-lg border-2 border-slate-900 {{ $chip }}"><i data-lucide="{{ $icon }}" class="h-5 w-5"></i></span>
                <div class="mt-4 font-display text-xl font-bold text-slate-900 sm:text-2xl">{{ number_format($value) }}</div>
                <div class="mt-1.5 text-sm font-semibold text-slate-700">{{ $label }}</div>
            </div>
        @endforeach
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        {{-- Active spin --}}
        <div class="glass rounded-2xl p-5">
            <h2 class="mb-4 text-sm font-bold text-slate-900">Live status</h2>
            @if ($activeSpin)
                <div class="rounded-xl border border-emerald-300 bg-emerald-50 p-4">
                    <div class="flex items-center gap-2 text-emerald-800">
                        <span class="relative flex h-2.5 w-2.5">
                            <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-emerald-400 opacity-75"></span>
                            <span class="relative inline-flex h-2.5 w-2.5 rounded-full bg-emerald-500"></span>
                        </span>
                        <span class="font-semibold">Spin in progress</span>
                    </div>
                    <p class="mt-2 text-sm text-slate-600">Player #{{ $activeSpin->player_id }} · started {{ $activeSpin->started_at?->diffForHumans() }}</p>
                </div>
            @else
                <div class="rounded-xl border border-slate-200 bg-slate-100 p-4 text-sm text-slate-600">
                    <span class="inline-block h-2 w-2 rounded-full bg-slate-500"></span> Idle — no active spin right now.
                </div>
            @endif
        </div>

        {{-- Wins by prize --}}
        <div class="glass rounded-2xl p-5 lg:col-span-2">
            <h2 class="mb-4 text-sm font-bold text-slate-900">Wins by prize</h2>
            @if ($winsByPrize->isEmpty())
                <p class="text-sm text-slate-600">No prizes have been won yet.</p>
            @else
                <div class="space-y-4">
                    @php $max = $winsByPrize->max('total') ?: 1; @endphp
                    @foreach ($winsByPrize as $row)
                        <div>
                            <div class="mb-1 flex items-center justify-between text-sm">
                                <span class="font-semibold text-slate-900">{{ $row->prize?->name ?? 'Unknown' }}</span>
                                <span class="font-semibold text-slate-900">{{ $row->total }}</span>
                            </div>
                            <div class="h-4 overflow-hidden rounded border-2 border-slate-900 bg-slate-100">
                                <div class="h-full bg-brand-500" style="width: {{ round($row->total / $max * 100) }}%"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</div>
