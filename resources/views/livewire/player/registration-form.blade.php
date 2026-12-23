<div class="w-full max-w-lg">
    <x-journey :current="3" />

    <div class="card">
        <div class="mb-6 text-center">
            <span class="mx-auto mb-4 grid h-14 w-14 place-items-center rounded-xl border-2 border-gold-500 bg-cherry-500 text-white lift"><i data-lucide="pencil" class="h-7 w-7"></i></span>
            <h1 class="text-3xl leading-tight italic text-heading">Almost there!</h1>
            <p class="mt-3 text-base text-body">Complete your details to unlock the wheel.</p>
        </div>

        @if ($fields->isEmpty())
            <div class="rounded-xl border-2 border-line bg-raised p-4 text-center text-sm text-muted">
                No additional details are required. You're ready to spin!
            </div>
            <a href="{{ route('spin') }}" wire:navigate class="btn-primary mt-6 w-full">Go to the wheel <i data-lucide="arrow-right" class="inline-block h-4 w-4 align-middle"></i></a>
        @else
            <form wire:submit="submit" class="space-y-5">
                @foreach ($fields as $field)
                    @php
                        $key = $field->field_key;
                        $options = collect($field->options ?? [])->map(fn ($o) => is_array($o)
                            ? ['label' => $o['label'] ?? $o['value'] ?? '', 'value' => (string) ($o['value'] ?? $o['label'] ?? '')]
                            : ['label' => (string) $o, 'value' => (string) $o]);
                    @endphp

                    <div>
                        @unless ($field->field_type === 'consent')
                            <label class="label" for="f-{{ $key }}">
                                {{ $field->label }}
                                @if ($field->is_required || $field->field_type === 'invoice')<span class="text-danger" aria-hidden="true">*</span><span class="sr-only">(required)</span>@endif
                            </label>
                        @endunless

                        @switch($field->field_type)
                            @case('select')
                                <select id="f-{{ $key }}" wire:model="responses.{{ $key }}" class="field" @error("responses.{$key}") aria-invalid="true" @enderror>
                                    <option value="">{{ $field->placeholder ?: 'Select an option' }}</option>
                                    @foreach ($options as $opt)
                                        <option value="{{ $opt['value'] }}">{{ $opt['label'] }}</option>
                                    @endforeach
                                </select>
                                @break

                            @case('radio')
                                <div class="space-y-2" id="f-{{ $key }}" role="group" aria-label="{{ $field->label }}">
                                    @foreach ($options as $opt)
                                        <label class="flex cursor-pointer items-center gap-3 min-h-12 rounded-xl border border-line-strong bg-night-900 px-4 py-3 text-base hover:border-gold-300 has-checked:border-gold-300 has-checked:bg-info-soft">
                                            <input type="radio" wire:model="responses.{{ $key }}" value="{{ $opt['value'] }}" class="h-5 w-5 shrink-0 accent-gold-500">
                                            <span>{{ $opt['label'] }}</span>
                                        </label>
                                    @endforeach
                                </div>
                                @break

                            @case('checkbox')
                                <div class="space-y-2" id="f-{{ $key }}" role="group" aria-label="{{ $field->label }}">
                                    @foreach ($options as $opt)
                                        <label class="flex cursor-pointer items-center gap-3 min-h-12 rounded-xl border border-line-strong bg-night-900 px-4 py-3 text-base hover:border-gold-300 has-checked:border-gold-300 has-checked:bg-info-soft">
                                            <input type="checkbox" wire:model="responses.{{ $key }}" value="{{ $opt['value'] }}" class="h-5 w-5 shrink-0 rounded accent-gold-500">
                                            <span>{{ $opt['label'] }}</span>
                                        </label>
                                    @endforeach
                                </div>
                                @break

                            @case('consent')
                                <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-line-strong bg-night-900 px-4 py-3 text-base has-checked:border-gold-300 has-checked:bg-info-soft">
                                    <input type="checkbox" wire:model="responses.{{ $key }}" class="mt-0.5 h-5 w-5 shrink-0 rounded accent-gold-500">
                                    <span>{{ $field->label }} @if ($field->is_required)<span class="text-danger" aria-hidden="true">*</span><span class="sr-only">(required)</span>@endif</span>
                                </label>
                                @break

                            @case('date')
                                <input id="f-{{ $key }}" type="date" wire:model="responses.{{ $key }}" class="field" @error("responses.{$key}") aria-invalid="true" @enderror>
                                @break

                            @case('number')
                                <input id="f-{{ $key }}" type="number" wire:model="responses.{{ $key }}" class="field" @error("responses.{$key}") aria-invalid="true" @enderror placeholder="{{ $field->placeholder }}">
                                @break

                            @case('email')
                                <input id="f-{{ $key }}" type="email" wire:model="responses.{{ $key }}" class="field" @error("responses.{$key}") aria-invalid="true" @enderror placeholder="{{ $field->placeholder }}" inputmode="email">
                                @break

                            @case('phone')
                                <input id="f-{{ $key }}" type="tel" wire:model="responses.{{ $key }}" class="field" @error("responses.{$key}") aria-invalid="true" @enderror placeholder="{{ $field->placeholder }}" inputmode="tel">
                                @break

                            @default
                                <input id="f-{{ $key }}" type="text" wire:model="responses.{{ $key }}" class="field" @error("responses.{$key}") aria-invalid="true" @enderror placeholder="{{ $field->placeholder }}">
                        @endswitch

                        @error("responses.{$key}")
                            <p role="alert" class="field-error">{{ $message }}</p>
                        @enderror
                        @error("responses.{$key}.*")
                            <p role="alert" class="field-error">{{ $message }}</p>
                        @enderror
                    </div>
                @endforeach

                @error('form') <p role="alert" class="field-error">{{ $message }}</p> @enderror

                <button type="submit" class="btn-primary w-full" wire:loading.attr="disabled">
                    <span wire:loading.remove wire:target="submit">Save & continue <i data-lucide="arrow-right" class="inline-block h-4 w-4 align-middle"></i></span>
                    <span wire:loading wire:target="submit">Saving…</span>
                </button>
            </form>
        @endif
    </div>
</div>
