<div class="w-full max-w-md">
    <x-journey :current="2" />

    <div class="card">
        <div class="mb-6 text-center">
            <span class="mx-auto mb-4 grid h-14 w-14 place-items-center rounded-xl border-[3px] border-slate-900 bg-brand-500 text-white pixel-shadow"><i data-lucide="mail-open" class="h-7 w-7"></i></span>
            <h1 class="text-xl font-bold leading-snug text-slate-900">Check your inbox</h1>
            <p class="mt-3 text-base text-slate-700">
                We sent a verification code to<br>
                <span class="font-bold break-all text-slate-900">{{ $email }}</span>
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
            <p role="status" class="mt-4 text-center text-sm font-bold text-brand-700">{{ $status }}</p>
        @endif

        <div class="mt-4 flex items-center justify-between text-sm text-slate-700">
            <a href="{{ route('player.register') }}" wire:navigate class="inline-flex min-h-11 items-center gap-1 font-bold hover:text-slate-900"><i data-lucide="arrow-left" class="h-4 w-4"></i> Change email</a>
            <button type="button" wire:click="resend" wire:loading.attr="disabled" class="min-h-11 font-bold text-brand-600 hover:text-brand-700 disabled:opacity-50">
                Resend code
            </button>
        </div>
    </div>
</div>
