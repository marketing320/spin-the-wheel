<div>
    <x-admin.page-header title="Prizes" subtitle="Configure the prizes and odds for your active campaign.">
        @if ($campaign)
            <button wire:click="create" class="btn-primary !py-2 text-sm">+ New prize</button>
        @endif
    </x-admin.page-header>

    @if (! $campaign)
        <div class="glass rounded-2xl p-8 text-center">
            <p class="text-muted">No active campaign. Activate one first.</p>
            <a href="{{ route('admin.campaigns') }}" class="mt-4 inline-block btn-primary !py-2 text-sm">Go to campaigns</a>
        </div>
    @else
        {{-- Probability / configuration panel --}}
        <div class="glass mb-5 rounded-2xl p-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex flex-wrap items-center gap-2 text-sm">
                    <span class="pill bg-raised text-body">Mode: {{ ucfirst($campaign->prize_mode) }}</span>
                    @if ($campaign->prize_mode === \App\Models\Campaign::MODE_STRICT)
                        <span class="pill bg-info-soft text-info ring-1 ring-info-line">Total: {{ number_format($config['total_percentage'], 2) }}%</span>
                    @else
                        <span class="pill bg-info-soft text-info ring-1 ring-info-line">Total weight: {{ $config['total_weight'] }}</span>
                    @endif
                </div>
                <button type="button" wire:click="autoDistributeByRarity"
                        data-swal-confirm-title="Recalculate prize odds?"
                        data-swal-confirm="Recalculate odds for every active prize based on rarity (Common gets the biggest share, Legendary the smallest)? This overwrites current values."
                        data-swal-confirm-button="Recalculate"
                        data-swal-confirm-tone="primary"
                        class="btn-ghost !py-1.5 text-xs">
                    <i data-lucide="shuffle" class="h-3.5 w-3.5"></i> Auto-distribute by rarity
                </button>
            </div>

            @if (! empty($config['warnings']))
                <div class="mt-3 space-y-2">
                    @foreach ($config['warnings'] as $warning)
                        <div class="flex items-start gap-2 rounded-xl bg-warn-soft px-3 py-2 text-sm text-warn ring-1 ring-warn-line">
                            <i data-lucide="triangle-alert" class="h-4 w-4 shrink-0"></i>
                            <span>{{ $warning }}</span>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="mt-3 flex items-center gap-2 rounded-xl bg-success-soft px-3 py-2 text-sm text-success ring-1 ring-success-line">
                    <i data-lucide="check" class="h-4 w-4 shrink-0"></i>
                    <span>Configuration looks good.</span>
                </div>
            @endif
        </div>

        <div class="glass overflow-hidden rounded-2xl">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b-2 border-line bg-raised text-sm text-body">
                        <tr>
                            @foreach ([
                                'name' => 'Name',
                                'rarity' => 'Rarity',
                                'type' => 'Type',
                                'odds' => $campaign->prize_mode === \App\Models\Campaign::MODE_STRICT ? 'Win chance' : 'Weight',
                                'stock' => 'Stock',
                                'is_active' => 'Active',
                            ] as $field => $label)
                                <th class="px-4 py-3">
                                    <button type="button" wire:click="sortBy('{{ $field }}')" class="inline-flex items-center min-h-8 gap-1 font-bold text-body hover:text-heading">
                                        {{ $label }}
                                        @if ($sortField === $field)
                                            <i data-lucide="{{ $sortDirection === 'asc' ? 'chevron-up' : 'chevron-down' }}" class="h-3.5 w-3.5 text-info"></i>
                                        @else
                                            <i data-lucide="chevrons-up-down" class="h-3.5 w-3.5 text-muted"></i>
                                        @endif
                                    </button>
                                </th>
                            @endforeach
                            <th class="px-4 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @forelse ($prizes as $prize)
                            <tr class="hover:bg-raised">
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-3">
                                        <span class="flex h-10 w-14 shrink-0 items-center justify-center rounded-md p-1" @if ($prize->color) style="background: {{ $prize->color }}" @endif>
                                            <img src="{{ $prize->pictureUrl() }}" alt="" class="h-full w-full object-contain">
                                        </span>
                                        <div class="font-semibold text-heading">{{ $prize->name }}</div>
                                    </div>
                                </td>
                                <td class="px-4 py-3"><x-rarity-badge :rarity="$prize->rarity" /></td>
                                <td class="px-4 py-3">
                                    @if ($prize->isVoucher())
                                        <span class="pill bg-info-soft text-info ring-1 ring-info-line"><i data-lucide="ticket" class="h-3 w-3"></i> Voucher</span>
                                    @else
                                        <span class="pill bg-raised text-muted">Physical</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-muted">
                                    <div x-data="{
                                            editing: false,
                                            value: {{ $campaign->prize_mode === \App\Models\Campaign::MODE_STRICT ? (float) ($prize->win_percentage ?? 0) : (int) ($prize->weight ?? 0) }},
                                            commit() {
                                                this.editing = false;
                                                $wire.updateOdds({{ $prize->id }}, this.value);
                                            },
                                         }">
                                        <button type="button" x-show="!editing" @click="editing = true" class="inline-flex min-h-9 items-center gap-1.5 rounded-lg px-2 font-bold text-heading hover:bg-raised-hover" aria-label="Edit odds for {{ $prize->name }}">
                                            @if ($campaign->prize_mode === \App\Models\Campaign::MODE_STRICT)
                                                {{ $prize->win_percentage !== null ? rtrim(rtrim(number_format((float) $prize->win_percentage, 2), '0'), '.') . '%' : '—' }}
                                            @else
                                                {{ $prize->weight ?? 0 }}
                                            @endif
                                            <i data-lucide="pencil" class="h-3.5 w-3.5 text-muted"></i>
                                        </button>
                                        <input x-show="editing" x-cloak aria-label="Odds for {{ $prize->name }}"
                                               x-ref="input"
                                               x-model.number="value"
                                               x-init="$watch('editing', (v) => v && $nextTick(() => $refs.input.focus()))"
                                               @keydown.enter="commit()"
                                               @keydown.escape="editing = false"
                                               @blur="commit()"
                                               type="number"
                                               step="{{ $campaign->prize_mode === \App\Models\Campaign::MODE_STRICT ? '0.01' : '1' }}"
                                               min="0"
                                               @if ($campaign->prize_mode === \App\Models\Campaign::MODE_STRICT) max="100" @endif
                                               class="w-20 rounded border border-line px-2 py-1 text-sm">
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-muted">
                                    @if ($prize->inventory_enabled)
                                        {{ $prize->inventory_quantity ?? 0 }}
                                    @else
                                        <span aria-hidden="true">∞</span><span class="sr-only">Unlimited</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    @if ($prize->is_active)
                                        <span class="pill bg-success-soft text-success ring-1 ring-success-line">Active</span>
                                    @else
                                        <span class="pill bg-raised text-body">Off</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center justify-end gap-1">
                                        <button wire:click="edit({{ $prize->id }})" class="row-action text-info hover:text-info">Edit</button>
                                        <button wire:click="duplicate({{ $prize->id }})" class="row-action text-muted hover:text-heading">Duplicate</button>
                                        <button wire:click="delete({{ $prize->id }})"
                                                data-swal-confirm-title="Delete prize?"
                                                data-swal-confirm="Delete this prize? This cannot be undone."
                                                data-swal-confirm-button="Delete"
                                                class="row-action text-danger hover:text-danger">Delete</button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-4 py-10 text-center text-muted">No prizes yet. Add your first one!</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <x-admin.modal :show="$showModal" :title="$editingId ? 'Edit prize' : 'New prize'">
        <form wire:submit="save" class="space-y-4">
            <div>
                <label class="label" for="prizes-name">Name</label>
                <input id="prizes-name" type="text" wire:model="name" class="field">
                @error('name') <p role="alert" class="field-error">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="label" for="prizes-description">Description</label>
                <textarea id="prizes-description" wire:model="description" rows="2" class="field"></textarea>
                @error('description') <p role="alert" class="field-error">{{ $message }}</p> @enderror
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="label" for="prizes-rarity">Rarity</label>
                    <select id="prizes-rarity" wire:model="rarity" class="field">
                        @foreach (\App\Models\Prize::RARITIES as $r)
                            <option value="{{ $r }}">{{ ucfirst($r) }}</option>
                        @endforeach
                    </select>
                    @error('rarity') <p role="alert" class="field-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="label" for="prizes-confetti-level">Confetti level</label>
                    <select id="prizes-confetti-level" wire:model="confetti_level" class="field">
                        @foreach (\App\Models\Prize::CONFETTI_LEVELS as $c)
                            <option value="{{ $c }}">{{ ucfirst($c) }}</option>
                        @endforeach
                    </select>
                    @error('confetti_level') <p role="alert" class="field-error">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="label" for="prizes-type">Prize type</label>
                    <select id="prizes-type" wire:model.live="type" class="field">
                        <option value="physical">Physical</option>
                        <option value="voucher">Voucher</option>
                    </select>
                    <p class="mt-1 text-xs text-muted">Every winner gets a one-time QR code. For physical prizes, staff can also scan the item.</p>
                    @error('type') <p role="alert" class="field-error">{{ $message }}</p> @enderror
                </div>
                @if ($type === 'voucher')
                    <div>
                        <label class="label" for="prizes-voucher-expiry-hours">Voucher expiry override (hours)</label>
                        <input id="prizes-voucher-expiry-hours" type="number" min="1" max="8760" wire:model="voucher_expiry_hours" class="field" placeholder="Uses global default">
                        <p class="mt-1 text-xs text-muted">Leave blank to use the global default (Settings → Redemption).</p>
                        @error('voucher_expiry_hours') <p role="alert" class="field-error">{{ $message }}</p> @enderror
                    </div>
                @else
                    <div>
                        <label class="label" for="prizes-item-barcode">Item barcode <span class="text-muted">(optional)</span></label>
                        {{-- Scanners press Enter after a code; that must not save the form. --}}
                        <input id="prizes-item-barcode" type="text" wire:model="item_barcode" maxlength="64" autocomplete="off" x-data @keydown.enter.prevent class="field" placeholder="Scan the packaging">
                        <p class="mt-1 text-xs text-muted">Leave blank to print a label from the Stock page.</p>
                        @error('item_barcode') <p role="alert" class="field-error">{{ $message }}</p> @enderror
                    </div>
                @endif
                <div class="col-span-2">
                        <label class="label" for="prizes-staff-redemption-reminder">Staff redemption reminder <span class="text-muted">(optional)</span></label>
                        <textarea id="prizes-staff-redemption-reminder" wire:model="staff_redemption_reminder" rows="3" maxlength="1000" class="field" placeholder="e.g. Minimum spend RM50. Not valid with other promotions."></textarea>
                        <p class="mt-1 text-xs text-muted">Shown as a warning to Sales / Staff and Admin users when they scan this prize's code.</p>
                        @error('staff_redemption_reminder') <p role="alert" class="field-error">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="flex min-h-11 items-center gap-2 text-sm font-semibold text-body">
                        <input type="checkbox" wire:model.live="custom_color" class="h-4 w-4 rounded accent-gold-500">
                        Choose my own slice colour
                    </label>
                    @if ($custom_color)
                        <div class="flex items-center gap-2">
                            <input id="prizes-color" type="color" wire:model="color" aria-label="Slice colour" class="h-11 w-14 cursor-pointer rounded-lg bg-transparent">
                            <input type="text" wire:model="color" aria-label="Slice colour hex code" class="field" placeholder="#12357a">
                        </div>
                    @else
                        <p class="text-xs text-muted">Slices alternate navy and red, like the poster.</p>
                    @endif
                    @error('color') <p role="alert" class="field-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="label" for="prizes-sort-order">Sort order</label>
                    <input id="prizes-sort-order" type="number" wire:model="sort_order" class="field">
                    @error('sort_order') <p role="alert" class="field-error">{{ $message }}</p> @enderror
                </div>
            </div>

            <div>
                <label class="label" for="prizes-segment-count">Wheel segments</label>
                <input id="prizes-segment-count" type="number" min="1" max="{{ \App\Livewire\Admin\Prizes::MAX_SEGMENT_COUNT }}" wire:model="segment_count" class="field" style="max-width: 8rem;">
                <p class="mt-1 text-xs text-muted">How many slots this prize occupies on the wheel — set above 1 to have it appear in multiple spots for visual variety. Its actual winning odds stay the total for the prize either way, not per-slot.</p>
                @error('segment_count') <p role="alert" class="field-error">{{ $message }}</p> @enderror
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="label" for="prizes-win-percentage">Win percentage (strict mode)</label>
                    <input id="prizes-win-percentage" type="number" step="0.01" min="0" max="100" wire:model="win_percentage" class="field" placeholder="0.00">
                    @error('win_percentage') <p role="alert" class="field-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="label" for="prizes-weight">Weight (weighted mode)</label>
                    <input id="prizes-weight" type="number" min="0" wire:model="weight" class="field" placeholder="0">
                    @error('weight') <p role="alert" class="field-error">{{ $message }}</p> @enderror
                </div>
            </div>

            <div>
                <label class="flex items-center gap-2 text-sm text-muted">
                    <input type="checkbox" wire:model.live="inventory_enabled" class="h-4 w-4 rounded accent-gold-500">
                    Track inventory for this prize
                </label>
                @if ($inventory_enabled)
                    <div class="mt-2">
                        <label class="label" for="prizes-inventory-quantity">Inventory quantity</label>
                        <input id="prizes-inventory-quantity" type="number" min="0" wire:model="inventory_quantity" class="field" placeholder="0">
                        @error('inventory_quantity') <p role="alert" class="field-error">{{ $message }}</p> @enderror
                    </div>
                @endif
            </div>

            <div>
                <label class="label" for="prizes-redemption-message">Redemption message</label>
                <textarea id="prizes-redemption-message" wire:model="redemption_message" rows="2" class="field" placeholder="Shown to the player after they win."></textarea>
                @error('redemption_message') <p role="alert" class="field-error">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="label" for="prizes-image">Prize image</label>
                @if ($image)
                    <img src="{{ $image->temporaryUrl() }}" alt="" class="mb-2 h-20 w-28 object-contain">
                @elseif ($existingImagePath)
                    <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($existingImagePath) }}" alt="" class="mb-2 h-20 w-28 object-contain">
                @endif
                <input id="prizes-image" type="file" wire:model="image" accept="image/jpeg,image/png,image/webp" class="field">
                <div wire:loading wire:target="image" class="mt-1 text-xs text-muted">Uploading…</div>
                @error('image') <p role="alert" class="field-error">{{ $message }}</p> @enderror
            </div>

            <label class="flex items-center gap-2 text-sm text-muted">
                <input type="checkbox" wire:model="is_active" class="h-4 w-4 rounded accent-gold-500">
                Prize is active (can be won)
            </label>

            <div class="flex justify-end gap-2 pt-2">
                <button type="button" wire:click="$set('showModal', false)" class="btn-ghost !py-2 text-sm">Cancel</button>
                <button type="submit" class="btn-primary !py-2 text-sm">Save prize</button>
            </div>
        </form>
    </x-admin.modal>
</div>
