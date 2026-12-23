<div class="w-full max-w-sm">
    <div class="mb-6 text-center">
        <div class="mx-auto grid h-14 w-14 place-items-center rounded-xl border-[3px] border-slate-900 bg-cherry-500 pixel-shadow"><i data-lucide="ferris-wheel" class="h-6 w-6 text-white"></i></div>
        <h1 class="mt-6 text-lg font-bold leading-relaxed font-display text-slate-900">Admin sign in</h1>
        <p class="mt-1 text-sm text-slate-600">{{ config('app.name') }} control panel</p>
    </div>

    <div class="card">
        <form wire:submit="login" class="space-y-4">
            <div>
                <label class="label" for="email">Email</label>
                <input id="email" type="email" wire:model="email" class="field" autofocus autocomplete="username">
                @error('email') <p role="alert" class="field-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="label" for="password">Password</label>
                <input id="password" type="password" wire:model="password" class="field" autocomplete="current-password">
                @error('password') <p role="alert" class="field-error">{{ $message }}</p> @enderror
            </div>
            <label class="flex items-center gap-2 text-sm text-slate-600">
                <input type="checkbox" wire:model="remember" class="h-4 w-4 rounded accent-brand-500">
                Remember me
            </label>
            <button type="submit" class="btn-primary w-full" wire:loading.attr="disabled">
                <span wire:loading.remove wire:target="login">Sign in</span>
                <span wire:loading wire:target="login">Signing in…</span>
            </button>
        </form>
    </div>
</div>
