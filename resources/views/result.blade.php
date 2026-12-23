<x-layouts.app title="Your Prize">
    <div class="w-full max-w-md" @if ($prize) data-confetti-level="{{ $prize->confetti_level }}" data-rarity="{{ $prize->rarity }}" @endif>
        <div class="card overflow-hidden !p-0 text-center">
            @if ($prize)
                <div class="win-burst border-b-[3px] border-slate-900 px-5 pt-6 pb-7">
                    <p class="font-display text-lg font-bold text-slate-900">You won!</p>
                    <div class="animate-float-slow mx-auto mt-5 grid h-32 w-32 place-items-center overflow-hidden rounded-2xl border-[3px] border-slate-900 bg-white pixel-shadow">
                        @if ($prize->imageUrl())
                            <img src="{{ $prize->imageUrl() }}" alt="" class="h-full w-full object-contain">
                        @else
                            <i data-lucide="gift" class="h-16 w-16 text-cherry-500"></i>
                        @endif
                    </div>
                </div>

                <div class="p-5 sm:p-7">
                    <x-fit-text as="h1" :text="$prize->name" max="1.75rem" />
                    <div class="mt-3 flex justify-center"><x-rarity-badge :rarity="$prize->rarity" /></div>

                    @if ($prize->description)
                        <p class="mt-4 text-base text-slate-700">{{ $prize->description }}</p>
                    @endif

                    @if ($voucher)
                        <x-voucher-ticket :voucher="$voucher" class="mt-5" />
                    @endif

                    @if ($prize->redemption_message)
                        <div class="mt-5 rounded-xl border-2 border-brand-500 bg-brand-50 p-4 text-left text-base text-slate-800">
                            <h2 class="mb-1.5 text-xs font-bold text-brand-700">How to redeem</h2>
                            {{ $prize->redemption_message }}
                        </div>
                    @endif

                    @if ($invoice)
                        <p class="mt-4 text-base text-slate-700">Invoice number: <span class="break-all font-bold text-slate-900">{{ $invoice }}</span></p>
                    @endif
            @else
                <div class="p-5 sm:p-7">
                    <i data-lucide="frown" class="mx-auto h-16 w-16 text-slate-500"></i>
                    <h1 class="mt-4 text-xl font-bold leading-snug text-slate-900">Better luck next time!</h1>
                    <p class="mt-3 text-base text-slate-700">No prize this round.</p>
            @endif

                    <div class="mt-7 flex flex-col gap-4">
                        <a href="{{ route('player.prizes') }}" wire:navigate class="btn-primary w-full"><i data-lucide="gift" class="h-4 w-4"></i> My prizes</a>
                        @if ($invoice)
                            <a href="{{ route('player.form') }}" wire:navigate class="btn-ghost w-full">Spin with another invoice</a>
                        @endif
                        <a href="{{ route('home') }}" wire:navigate class="btn-ghost w-full">Back to home</a>
                        <a href="{{ route('live-view') }}" target="_blank" class="inline-flex min-h-11 items-center justify-center gap-2 text-sm font-bold text-slate-700 hover:text-slate-900">Watch the live screen <i data-lucide="tv" class="h-4 w-4"></i></a>
                    </div>
                </div>
        </div>
    </div>
</x-layouts.app>
