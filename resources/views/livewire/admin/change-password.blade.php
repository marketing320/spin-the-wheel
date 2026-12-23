<div>
    <x-admin.page-header title="Change password" subtitle="Update the password for your own account." />

    <div class="glass max-w-lg rounded-2xl p-6">
        <form wire:submit="updatePassword" class="space-y-4">
            <div>
                <label class="label" for="change-password-current-password">Current password</label>
                <input id="change-password-current-password" type="password" wire:model="current_password" class="field" autocomplete="current-password">
                @error('current_password') <p role="alert" class="field-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="label" for="change-password-password">New password</label>
                <input id="change-password-password" type="password" wire:model="password" class="field" autocomplete="new-password">
                @error('password') <p role="alert" class="field-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="label" for="change-password-password-confirmation">Confirm new password</label>
                <input id="change-password-password-confirmation" type="password" wire:model="password_confirmation" class="field" autocomplete="new-password">
            </div>
            <div class="flex justify-end pt-2">
                <button type="submit" class="btn-primary !py-2 text-sm">Update password</button>
            </div>
        </form>
    </div>
</div>
