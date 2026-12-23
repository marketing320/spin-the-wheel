<div>
    <x-admin.page-header title="Form Builder" subtitle="Design the registration form players complete before spinning.">
        @if ($campaign)
            <button wire:click="create" class="btn-primary !py-2 text-sm">+ New field</button>
        @endif
    </x-admin.page-header>

    @if (! $campaign)
        <div class="card text-center">
            <p class="text-slate-600">There is no active campaign yet. Activate a campaign before building its registration form.</p>
            <a href="{{ route('admin.campaigns') }}" wire:navigate class="btn-primary mt-4 inline-block !py-2 text-sm">Go to campaigns <i data-lucide="arrow-right" class="inline-block h-4 w-4"></i></a>
        </div>
    @else
        <div class="glass mb-5 rounded-2xl p-4 text-sm text-slate-600">
            These fields appear on the player's <span class="text-slate-800">/player/form</span> page after email verification, and must be completed before spinning.
            Supported types: text, email, phone, number, select, radio, checkbox, date, consent and invoice. An invoice field gives one spin per invoice number.
            A <span class="text-slate-800">consent</span> field renders as a required agreement checkbox the player must tick.
        </div>

        <div class="glass overflow-hidden rounded-2xl">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b-2 border-slate-300 bg-slate-50 text-sm text-slate-700">
                        <tr>
                            <th class="px-4 py-3">Order</th>
                            <th class="px-4 py-3">Label</th>
                            <th class="px-4 py-3">Type</th>
                            <th class="px-4 py-3">Required</th>
                            <th class="px-4 py-3">Active</th>
                            <th class="px-4 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @forelse ($fields as $f)
                            <tr class="hover:bg-slate-100">
                                <td class="px-4 py-3 text-slate-600">{{ $f->sort_order }}</td>
                                <td class="px-4 py-3">
                                    <div class="font-semibold text-slate-900">{{ $f->label }}</div>
                                    <div class="text-xs text-slate-600">{{ $f->field_key }}</div>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="pill bg-slate-100 text-slate-700">{{ ucfirst($f->field_type) }}</span>
                                </td>
                                <td class="px-4 py-3 text-slate-600">{{ $f->is_required ? 'Yes' : 'No' }}</td>
                                <td class="px-4 py-3">
                                    @if ($f->is_active)
                                        <span class="pill bg-emerald-50 text-emerald-800 ring-1 ring-emerald-300">Active</span>
                                    @else
                                        <span class="pill bg-slate-100 text-slate-600">Inactive</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center justify-end gap-1">
                                        <button wire:click="edit({{ $f->id }})" class="row-action text-brand-700 hover:text-brand-700">Edit</button>
                                        <button wire:click="delete({{ $f->id }})"
                                                data-swal-confirm-title="Delete field?"
                                                data-swal-confirm="Delete this form field? This cannot be undone."
                                                data-swal-confirm-button="Delete"
                                                class="row-action text-rose-700 hover:text-rose-700">Delete</button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-4 py-10 text-center text-slate-600">No fields yet. Add your first field!</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <x-admin.modal :show="$showModal" :title="$editingId ? 'Edit field' : 'New field'">
            <form wire:submit="save" class="space-y-4">
                <div>
                    <label class="label" for="forms-builder-label">Label</label>
                    <input id="forms-builder-label" type="text" wire:model.live.debounce.400ms="label" class="field" placeholder="e.g. Full name">
                    @error('label') <p role="alert" class="field-error">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="label" for="forms-builder-field-key">Field key</label>
                    <input id="forms-builder-field-key" type="text" wire:model="field_key" class="field">
                    <p class="mt-1 text-xs text-slate-600">Stored with the response. Letters, numbers, dashes and underscores only. Must be unique in this campaign.</p>
                    @error('field_key') <p role="alert" class="field-error">{{ $message }}</p> @enderror
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="label" for="forms-builder-field-type">Type</label>
                        <select id="forms-builder-field-type" wire:model.live="field_type" class="field">
                            @foreach (\App\Models\FormField::TYPES as $type)
                                <option value="{{ $type }}">{{ ucfirst($type) }}</option>
                            @endforeach
                        </select>
                        @error('field_type') <p role="alert" class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="label" for="forms-builder-sort-order">Sort order</label>
                        <input id="forms-builder-sort-order" type="number" wire:model="sort_order" class="field">
                        @error('sort_order') <p role="alert" class="field-error">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div>
                    <label class="label" for="forms-builder-placeholder">Placeholder <span class="text-slate-600">(optional)</span></label>
                    <input id="forms-builder-placeholder" type="text" wire:model="placeholder" class="field">
                    @error('placeholder') <p role="alert" class="field-error">{{ $message }}</p> @enderror
                </div>

                @if (in_array($field_type, \App\Models\FormField::OPTION_TYPES))
                    <div>
                        <div class="label">Options</div>
                        <div class="space-y-2">
                            @foreach ($options as $i => $option)
                                <div wire:key="option-{{ $i }}">
                                    <div class="flex items-center gap-2">
                                        <input type="text" wire:model="options.{{ $i }}.label" aria-label="Option {{ $i + 1 }} label" class="field" placeholder="Label">
                                        <input type="text" wire:model="options.{{ $i }}.value" aria-label="Option {{ $i + 1 }} value" class="field" placeholder="Value">
                                        <button type="button" wire:click="removeOption({{ $i }})" aria-label="Remove option {{ $i + 1 }}" class="grid h-11 w-11 shrink-0 place-items-center rounded-lg text-rose-700 hover:bg-rose-50"><i data-lucide="x" class="h-5 w-5"></i></button>
                                    </div>
                                    @error("options.{$i}.label") <p role="alert" class="field-error">{{ $message }}</p> @enderror
                                    @error("options.{$i}.value") <p role="alert" class="field-error">{{ $message }}</p> @enderror
                                </div>
                            @endforeach
                        </div>
                        @error('options') <p role="alert" class="field-error">{{ $message }}</p> @enderror
                        <button type="button" wire:click="addOption" class="btn-ghost mt-2 !py-1.5 text-xs">+ Add option</button>
                    </div>
                @endif

                <div>
                    <label class="label" for="forms-builder-validation-rules-input">Validation rules <span class="text-slate-600">(optional)</span></label>
                    <input id="forms-builder-validation-rules-input" type="text" wire:model="validation_rules_input" class="field" placeholder="e.g. min:3,max:20">
                    <p class="mt-1 text-xs text-slate-600">Comma-separated Laravel validation rules applied to this field's response.</p>
                    @error('validation_rules_input') <p role="alert" class="field-error">{{ $message }}</p> @enderror
                </div>

                <div class="flex flex-wrap gap-6">
                    <label class="flex items-center gap-2 text-sm text-slate-600">
                        <input type="checkbox" wire:model="is_required" class="h-4 w-4 rounded accent-brand-500">
                        Required
                    </label>
                    <label class="flex items-center gap-2 text-sm text-slate-600">
                        <input type="checkbox" wire:model="is_active" class="h-4 w-4 rounded accent-brand-500">
                        Active
                    </label>
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" wire:click="$set('showModal', false)" class="btn-ghost !py-2 text-sm">Cancel</button>
                    <button type="submit" class="btn-primary !py-2 text-sm">Save field</button>
                </div>
            </form>
        </x-admin.modal>
    @endif
</div>
