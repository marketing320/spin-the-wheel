<div>
    <x-admin.page-header title="Campaigns" subtitle="Create and control your prize campaigns.">
        <button wire:click="create" class="btn-primary !py-2 text-sm">+ New campaign</button>
    </x-admin.page-header>

    <div class="glass overflow-hidden rounded-2xl">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-slate-200 text-xs text-slate-600">
                    <tr>
                        <th class="px-4 py-3">Name</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Mode</th>
                        <th class="px-4 py-3">Prizes</th>
                        <th class="px-4 py-3">Spins</th>
                        <th class="px-4 py-3">Window</th>
                        <th class="px-4 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @forelse ($campaigns as $c)
                        <tr class="hover:bg-slate-100">
                            <td class="px-4 py-3">
                                <div class="font-semibold text-slate-900">{{ $c->name }}</div>
                                <div class="text-xs text-slate-600">{{ $c->slug }}</div>
                            </td>
                            <td class="px-4 py-3">
                                @if ($c->active)
                                    <span class="pill bg-emerald-50 text-emerald-800 ring-1 ring-emerald-300"><span class="inline-block h-2 w-2 rounded-full bg-emerald-400"></span> Active</span>
                                @else
                                    <span class="pill bg-slate-100 text-slate-700">{{ ucfirst($c->status) }}</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-slate-600">{{ ucfirst($c->prize_mode) }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $c->prizes_count }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $c->spin_sessions_count }}</td>
                            <td class="px-4 py-3 text-xs text-slate-600">
                                {{ $c->starts_at?->format('M j, Y') ?? '—' }} <i data-lucide="arrow-right" class="inline h-3.5 w-3.5"></i> {{ $c->ends_at?->format('M j, Y') ?? '∞' }}
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex items-center justify-end gap-2">
                                    @unless ($c->active)
                                        <button wire:click="activate({{ $c->id }})" class="text-xs font-semibold text-emerald-800 hover:text-emerald-900">Activate</button>
                                    @endunless
                                    <button wire:click="edit({{ $c->id }})" class="row-action text-brand-700 hover:text-brand-600">Edit</button>
                                    <button wire:click="delete({{ $c->id }})"
                                            data-swal-confirm-title="Delete campaign?"
                                            data-swal-confirm="Delete this campaign and all its data? This cannot be undone."
                                            data-swal-confirm-button="Delete"
                                            class="row-action text-rose-700 hover:text-rose-800">Delete</button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-4 py-10 text-center text-slate-600">No campaigns yet. Create your first one!</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <x-admin.modal :show="$showModal" :title="$editingId ? 'Edit campaign' : 'New campaign'">
        <form wire:submit="save" class="space-y-4">
            <div>
                <label class="label" for="campaigns-name">Name</label>
                <input id="campaigns-name" type="text" wire:model.live.debounce.400ms="name" class="field">
                @error('name') <p role="alert" class="field-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="label" for="campaigns-slug">Slug</label>
                <input id="campaigns-slug" type="text" wire:model="slug" class="field">
                @error('slug') <p role="alert" class="field-error">{{ $message }}</p> @enderror
            </div>
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="label" for="campaigns-status">Status</label>
                    <select id="campaigns-status" wire:model="status" class="field">
                        <option value="draft">Draft</option>
                        <option value="active">Active</option>
                        <option value="paused">Paused</option>
                        <option value="ended">Ended</option>
                    </select>
                </div>
                <div>
                    <label class="label" for="campaigns-prize-mode">Prize mode</label>
                    <select id="campaigns-prize-mode" wire:model="prize_mode" class="field">
                        <option value="weighted">Weighted</option>
                        <option value="strict">Strict %</option>
                    </select>
                </div>
            </div>
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="label" for="campaigns-starts-at">Starts at</label>
                    <input id="campaigns-starts-at" type="datetime-local" wire:model="starts_at" class="field">
                </div>
                <div>
                    <label class="label" for="campaigns-ends-at">Ends at</label>
                    <input id="campaigns-ends-at" type="datetime-local" wire:model="ends_at" class="field">
                    @error('ends_at') <p role="alert" class="field-error">{{ $message }}</p> @enderror
                </div>
            </div>
            <label class="flex items-center gap-2 text-sm text-slate-600">
                <input type="checkbox" wire:model="vouchers_expire_at_end" class="h-4 w-4 rounded accent-brand-500">
                Vouchers stay valid until the campaign ends
            </label>
            <label class="flex items-center gap-2 text-sm text-slate-600">
                <input type="checkbox" wire:model="active" class="h-4 w-4 rounded accent-brand-500">
                Make this the active campaign
            </label>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" wire:click="$set('showModal', false)" class="btn-ghost !py-2 text-sm">Cancel</button>
                <button type="submit" class="btn-primary !py-2 text-sm">Save campaign</button>
            </div>
        </form>
    </x-admin.modal>
</div>
