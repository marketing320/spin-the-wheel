<x-layouts.app title="Your Prize">
    <div class="w-full max-w-md" @if ($prize) data-confetti-level="{{ $prize->confetti_level }}" data-rarity="{{ $prize->rarity }}" @endif>
        <div class="card overflow-hidden !p-0 text-center">
            @if ($prize)
                <div class="win-burst border-b-2 border-gold-500 px-5 pt-6 pb-7">
                    <p class="text-gold-foil font-display text-4xl font-black italic">You won!</p>
                    <img src="{{ $prize->pictureUrl() }}" alt="" class="animate-float-slow mx-auto mt-4 h-40 w-60 object-contain">
                </div>

                <div class="p-5 sm:p-7">
                    <x-fit-text as="h1" :text="$prize->name" max="1.75rem" />
                    <div class="mt-3 flex justify-center"><x-rarity-badge :rarity="$prize->rarity" /></div>

                    @if ($prize->description)
                        <p class="mt-4 text-base text-body">{{ $prize->description }}</p>
                    @endif

                    @if ($voucher)
                        <x-voucher-ticket :voucher="$voucher" class="mt-5" />
                    @endif

                    @if ($prize->redemption_message)
                        <div data-while-usable @class(['mt-5 rounded-xl border border-info-line bg-info-soft p-4 text-left text-base text-body', 'hidden' => $voucher && ! $voucher->isRedeemable()])>
                            <h2 class="mb-1.5 text-sm !text-info">How to redeem</h2>
                            {{ $prize->redemption_message }}
                        </div>
                    @endif

                    @if ($invoice)
                        <p class="mt-4 text-base text-body">Invoice number: <span class="break-all font-bold text-heading">{{ $invoice }}</span></p>
                    @endif
            @else
                <div class="p-5 sm:p-7">
                    <i data-lucide="frown" class="mx-auto h-16 w-16 text-gold-300"></i>
                    <h1 class="mt-4 text-2xl font-bold leading-snug text-heading">Better luck next time!</h1>
                    <p class="mt-3 text-base text-body">No prize this round.</p>
            @endif

                    <div class="mt-7 flex flex-col gap-4">
                        <a href="{{ route('player.prizes') }}" wire:navigate class="btn-primary w-full"><i data-lucide="gift" class="h-4 w-4"></i> My prizes</a>
                        @if ($invoice)
                            <a href="{{ route('player.form') }}" wire:navigate class="btn-ghost w-full">Spin with another invoice</a>
                        @endif
                        <a href="{{ route('home') }}" wire:navigate class="btn-ghost w-full">Back to home</a>
                        <a href="{{ route('live-view') }}" target="_blank" class="inline-flex min-h-11 items-center justify-center gap-2 text-sm font-bold text-body hover:text-heading">Watch the live screen <i data-lucide="tv" class="h-4 w-4"></i></a>
                    </div>
                </div>
        </div>
    </div>
</x-layouts.app>
