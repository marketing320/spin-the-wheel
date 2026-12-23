<div class="w-full max-w-md">
    <x-journey :current="2" />

    <div class="card">
        <div class="mb-6 text-center">
            <span class="mx-auto mb-4 grid h-14 w-14 place-items-center rounded-xl border-2 border-gold-500 bg-cherry-500 text-white lift"><i data-lucide="mail-open" class="h-7 w-7"></i></span>
            <h1 class="text-3xl leading-tight italic text-heading">Check your inbox</h1>
            <p class="mt-3 text-base text-body">
                We sent a verification code to<br>
                <span class="font-bold break-all text-heading">{{ $email }}</span>
            </p>
        </div>

        <form wire:submit="verify" class="space-y-4">
            <div>
                <label class="label" for="code">Verification code</label>
                <input
                    id="code"
                    type="text"
                    wire:model="code"
                    class="field text-center text-2xl font-bold tracking-[0.4em]"
                    placeholder="••••••"
                    inputmode="numeric"
                    autocomplete="one-time-code"
                    maxlength="8"
                    autofocus
                    @error('code') aria-invalid="true" aria-describedby="code-error" @enderror
                >
                @error('code')
                    <p id="code-error" role="alert" class="field-error">{{ $message }}</p>
                @enderror
            </div>

            <button type="submit" class="btn-primary w-full" wire:loading.attr="disabled">
                <span wire:loading.remove wire:target="verify">Verify & continue</span>
                <span wire:loading wire:target="verify">Verifying…</span>
            </button>
        </form>

        @if ($status)
            <p role="status" class="mt-4 text-center text-sm font-bold text-info">{{ $status }}</p>
        @endif

        <div class="mt-4 flex items-center justify-between text-sm text-body">
            <a href="{{ route('player.register') }}" wire:navigate class="inline-flex min-h-11 items-center gap-1 font-bold hover:text-heading"><i data-lucide="arrow-left" class="h-4 w-4"></i> Change email</a>
            <button type="button" wire:click="resend" wire:loading.attr="disabled" class="min-h-11 font-bold text-info hover:text-info disabled:opacity-50">
                Resend code
            </button>
        </div>
    </div>
</div>
