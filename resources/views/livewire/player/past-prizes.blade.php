{{-- A redeemed ticket stays a moment, then moves to Earlier wins. --}}
<div class="w-full max-w-lg" x-data x-on:prize-ticket-changed.window="setTimeout(() => $wire.$refresh(), 6000)">
    <div class="mb-6 text-center">
        <h1 class="text-3xl leading-tight italic text-heading">My Prizes</h1>
    </div>

    @if ($ready->isEmpty() && $results->isEmpty())
        <div class="card text-center">
            <span class="mx-auto grid h-16 w-16 place-items-center rounded-xl border-2 border-gold-500 bg-cherry-500 text-white lift"><i data-lucide="gift" class="h-8 w-8"></i></span>
            <p class="mt-5 text-base text-body">You haven't won anything yet. Give the wheel a spin!</p>
            <a href="{{ route('spin') }}" wire:navigate class="btn-primary mt-5 w-full">Spin the wheel</a>
        </div>
    @endif

    @if ($ready->isNotEmpty())
        <section class="mb-8 space-y-5" aria-labelledby="ready-heading">
            <h2 id="ready-heading" class="text-lg font-bold text-heading">Ready to claim ({{ $ready->count() }})</h2>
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
            <h2 id="history-heading" class="mb-3 text-lg font-bold text-heading">{{ $ready->isNotEmpty() ? 'Earlier wins' : 'Your wins' }}</h2>
            <ul class="card divide-y divide-line !px-4 !py-1">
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
