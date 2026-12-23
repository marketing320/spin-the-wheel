<div class="w-full max-w-lg">
    <div class="mb-6 text-center">
        <h1 class="text-xl font-bold leading-snug text-slate-900">My Prizes</h1>
    </div>

    @if ($ready->isEmpty() && $results->isEmpty())
        <div class="card text-center">
            <span class="mx-auto grid h-16 w-16 place-items-center rounded-xl border-[3px] border-slate-900 bg-sun-500 text-slate-900 pixel-shadow"><i data-lucide="gift" class="h-8 w-8"></i></span>
            <p class="mt-5 text-base text-slate-700">You haven't won anything yet. Give the wheel a spin!</p>
            <a href="{{ route('spin') }}" wire:navigate class="btn-primary mt-5 w-full">Spin the wheel</a>
        </div>
    @endif

    @if ($ready->isNotEmpty())
        <section class="mb-8 space-y-5" aria-labelledby="ready-heading">
            <h2 id="ready-heading" class="text-sm font-bold text-slate-900">Ready to redeem ({{ $ready->count() }})</h2>
            @foreach ($ready as $result)
                <div class="card" wire:key="ready-{{ $result->id }}">
                    <x-prize-row :result="$result" />
                    <x-voucher-ticket :voucher="$result->voucher" class="mt-4" />
                </div>
            @endforeach
        </section>
    @endif

    @if ($results->isNotEmpty())
        <section aria-labelledby="history-heading">
            <h2 id="history-heading" class="mb-3 text-sm font-bold text-slate-900">{{ $ready->isNotEmpty() ? 'Earlier wins' : 'Your wins' }}</h2>
            <ul class="card divide-y-2 divide-slate-200 !px-4 !py-1">
                @foreach ($results as $result)
                    <li class="py-4" wire:key="result-{{ $result->id }}">
                        <x-prize-row :result="$result" :muted="(bool) $result->voucher" />
                    </li>
                @endforeach
            </ul>

            <div class="mt-5">
                {{ $results->links() }}
            </div>
        </section>
    @endif

    <div class="mt-7 text-center">
        <a href="{{ route('home') }}" wire:navigate class="btn-ghost w-full">Back to home</a>
    </div>
</div>
