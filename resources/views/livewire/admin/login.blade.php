<div class="w-full max-w-sm">
    <div class="mb-6 text-center">
        <img src="{{ asset('logo.png') }}" alt="{{ config('app.name') }}" class="mx-auto h-16 w-auto object-contain">
        <h1 class="mt-6 text-2xl font-bold leading-snug text-heading">Admin sign in</h1>
        <p class="mt-1 text-sm text-muted">{{ config('app.name') }} control panel</p>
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
            <label class="flex items-center gap-2 text-sm text-muted">
                <input type="checkbox" wire:model="remember" class="h-4 w-4 rounded accent-gold-500">
                Remember me
            </label>
            <button type="submit" class="btn-primary w-full" wire:loading.attr="disabled">
                <span wire:loading.remove wire:target="login">Sign in</span>
                <span wire:loading wire:target="login">Signing in…</span>
            </button>
        </form>
    </div>
</div>
