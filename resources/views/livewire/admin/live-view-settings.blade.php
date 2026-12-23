<div>
    <x-admin.page-header title="Live View"
        subtitle="Control what the public /live-view screen shows during and between spins." />

    <div class="glass max-w-3xl p-6">
        <form wire:submit="save" class="space-y-6">
            <div class="space-y-4">
                <div>
                    <h3 class="text-sm font-bold leading-relaxed text-slate-900">Player privacy</h3>
                    <p class="mt-0.5 text-xs text-slate-600">
                        Decide how much of the current player's identity appears on the big screen.
                    </p>
                </div>

                <label class="flex items-start gap-3 text-sm text-slate-600">
                    <input type="checkbox" wire:model="show_player_name" class="mt-0.5 h-4 w-4 rounded accent-brand-500">
                    <span>
                        Show player display name
                        <span class="mt-0.5 block text-xs text-slate-600">
                            When enabled, the spinning player's chosen display name is shown on the live screen.
                        </span>
                    </span>
                </label>
                @error('show_player_name') <p role="alert" class="field-error">{{ $message }}</p> @enderror

                <label class="flex items-start gap-3 text-sm text-slate-600">
                    <input type="checkbox" wire:model="show_masked_email" class="mt-0.5 h-4 w-4 rounded accent-brand-500">
                    <span>
                        Show masked email only
                        <span class="mt-0.5 block text-xs text-slate-600">
                            Protects privacy by revealing only a masked address such as
                            <code class="rounded bg-slate-100 px-1 text-slate-600">j****@example.com</code>
                            instead of the full email.
                        </span>
                    </span>
                </label>
                @error('show_masked_email') <p role="alert" class="field-error">{{ $message }}</p> @enderror
            </div>

            <div class="border-t border-slate-200 pt-6 space-y-4">
                <div>
                    <h3 class="text-sm font-bold leading-relaxed text-slate-900">After a win</h3>
                    <p class="mt-0.5 text-xs text-slate-600">
                        What happens once a prize has been revealed.
                    </p>
                </div>

                <div>
                    <label class="label" for="live-view-settings-auto-reset-seconds">Auto-reset to idle (seconds)</label>
                    <input id="live-view-settings-auto-reset-seconds" type="number" wire:model="auto_reset_seconds" min="3" max="120" class="field">
                    <p class="mt-1 text-xs text-slate-600">How long the result stays on screen before returning to the idle screen (3–120s).</p>
                    @error('auto_reset_seconds') <p role="alert" class="field-error">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="border-t border-slate-200 pt-6 space-y-4">
                <div>
                    <h3 class="text-sm font-bold leading-relaxed text-slate-900">Spin &amp; win banner</h3>
                    <p class="mt-0.5 text-xs text-slate-600">
                        The “Spin &amp; win!” banner shown while the wheel is idle. It hides when a spin starts and returns when the screen goes back to idle.
                    </p>
                </div>

                <label class="flex items-start gap-3 text-sm text-slate-600">
                    <input type="checkbox" wire:model="cta_enabled" class="mt-0.5 h-4 w-4 rounded accent-brand-500">
                    <span>
                        Show the banner
                        <span class="mt-0.5 block text-xs text-slate-600">
                            Applies to Live View, Roadshow Live and Front View.
                        </span>
                    </span>
                </label>
                @error('cta_enabled') <p role="alert" class="field-error">{{ $message }}</p> @enderror

                <div>
                    <label class="label" for="live-view-settings-cta-color">Banner color</label>
                    <select id="live-view-settings-cta-color" wire:model="cta_color" class="field">
                        <option value="sun">Sun (yellow)</option>
                        <option value="grass">Grass (green)</option>
                        <option value="grape">Grape (purple)</option>
                        <option value="tangerine">Tangerine (orange)</option>
                        <option value="aqua">Aqua (teal)</option>
                        <option value="bubble">Bubble (pink)</option>
                    </select>
                    <p class="mt-1 text-xs text-slate-600">The banner's background color.</p>
                    @error('cta_color') <p role="alert" class="field-error">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="flex justify-end pt-2">
                <button type="submit" class="btn-primary !py-2 text-sm">Save live view settings</button>
            </div>
        </form>
    </div>
</div>
