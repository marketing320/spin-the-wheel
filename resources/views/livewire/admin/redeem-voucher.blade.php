@php
    $refused = $pending && ! $pending['redeemable'];
    $wasRedeemed = $refused && $pending['status'] === 'redeemed';
@endphp
<div x-data
     x-on:code-scanned.window="$wire.set('codeInput', $event.detail.code, false); $wire.call('scan', true)"
     x-on:keydown.escape.window="$wire.pending && $wire.call('cancel')">
    <x-admin.page-header title="Redeem Prize" subtitle="Scan the customer's QR code, check the details, then press Hand over." />

    @if ($error && ! $pending)
        <div role="alert" class="mb-4 max-w-3xl rounded-xl border-2 border-danger-line bg-danger-soft px-4 py-3 text-base font-bold text-danger">
            {{ $error }}
        </div>
    @elseif ($success)
        <div role="status" class="mb-4 flex max-w-3xl items-center gap-3 rounded-xl border-2 border-success-line bg-success-soft px-4 py-3 text-base font-bold text-success">
            <i data-lucide="circle-check" class="h-6 w-6 shrink-0"></i> {{ $success }}
        </div>
    @endif

    {{-- One element that is the scan box on the page, and the popup once a code
         has been read. The scan box lives inside it in both states, so the
         camera can stay on between the customer's code and an item. --}}
    <div @class(['redeem-overlay' => $pending])>
        <div id="redeem-popup" tabindex="-1"
             @if ($pending) role="dialog" aria-modal="true" aria-labelledby="redeem-title" @endif
             @class(['redeem-popup' => $pending, 'redeem-popup-refused' => $refused, 'max-w-3xl' => ! $pending])>
            @if ($pending)
                <div wire:key="popup-{{ $pending['voucher_id'] }}-{{ $pending['status'] }}">
                    <div @class(['win-burst redeem-hero', 'redeem-hero-refused' => $refused])>
                        <button type="button" wire:click="cancel" aria-label="Close" class="absolute top-2 right-2 grid h-11 w-11 place-items-center rounded-full text-white/80 hover:bg-night-950/40 hover:text-white">
                            <i data-lucide="x" class="h-5 w-5"></i>
                        </button>
                        @if ($refused)
                            <span class="redeem-seal border-danger-line bg-danger-soft text-danger">
                                <svg viewBox="0 0 24 24" class="h-10 w-10" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg>
                            </span>
                            <h2 id="redeem-title" class="mt-3 font-display text-2xl font-black italic text-white">{{ $wasRedeemed ? 'Already redeemed' : 'Expired' }}</h2>
                            <p class="mt-1 text-lg font-bold text-white">Do not hand out.</p>
                        @else
                            <p class="text-gold-foil font-display text-lg font-black italic">Ready to redeem</p>
                            <img src="{{ $pending['prize_image'] }}" alt="" class="redeem-prize">
                        @endif
                    </div>

                    <div class="px-5 pt-4 text-center">
                        @if ($refused)
                            <p class="font-display text-xl font-bold text-heading">{{ $pending['prize_name'] }}</p>
                        @else
                            <h2 id="redeem-title" class="font-display text-2xl leading-tight font-bold text-heading">{{ $pending['prize_name'] }}</h2>
                        @endif
                        <div class="mt-2 flex flex-wrap items-center justify-center gap-2">
                            <span class="pill bg-raised text-body ring-1 ring-line"><i data-lucide="{{ $pending['physical'] ? 'package' : 'ticket' }}" class="h-3.5 w-3.5"></i> {{ $pending['physical'] ? 'Physical item' : 'Voucher' }}</span>
                            <span class="font-mono text-base font-bold tracking-wider text-info">{{ $pending['code'] }}</span>
                        </div>
                        <p @class(['mt-2 text-sm', 'font-bold text-danger' => $refused, 'text-muted' => ! $refused])>
                            @if ($wasRedeemed)
                                {{ $pending['claimed_at'] ? "Redeemed on {$pending['claimed_at']}" : 'Redeemed' }}{{ $pending['claimed_by'] ? " with {$pending['claimed_by']}" : '' }}
                            @elseif ($refused)
                                Stopped working on {{ $pending['expires_at_human'] }}
                            @else
                                Valid until {{ $pending['expires_at_human'] }}
                            @endif
                        </p>
                    </div>

                    <div class="px-5 pt-4 pb-5">
                        <dl class="divide-y divide-line rounded-xl border border-line bg-night-900 px-4">
                            @foreach (array_filter([
                                'Invoice' => $pending['invoice_number'],
                                'Name' => $pending['masked_full_name'],
                                'Phone' => $pending['masked_phone'],
                                'Email' => $pending['masked_email'],
                            ]) as $label => $value)
                                <div class="flex items-baseline justify-between gap-4 py-2.5">
                                    <dt class="shrink-0 text-sm text-muted">{{ $label }}</dt>
                                    <dd @class(['min-w-0 text-right break-all', 'font-mono text-base font-bold text-gold-200' => $label === 'Invoice', 'text-sm font-semibold text-body' => $label !== 'Invoice'])>{{ $value }}</dd>
                                </div>
                            @endforeach
                        </dl>

                        @if (! $refused && $pending['staff_redemption_reminder'])
                            <p class="mt-3 flex items-start gap-2 rounded-xl border-2 border-warn-line bg-warn-soft p-3 text-left text-base font-bold text-warn"><i data-lucide="triangle-alert" class="mt-1 h-4 w-4 shrink-0"></i> {{ $pending['staff_redemption_reminder'] }}</p>
                        @endif

                        @if ($error)
                            <p role="alert" class="mt-3 rounded-xl border-2 border-danger-line bg-danger-soft p-3 text-base font-bold text-danger">{{ $error }}</p>
                        @endif

                        @if ($refused)
                            <button type="button" wire:click="cancel" class="btn-primary mt-4 w-full !py-3.5 text-lg">Scan next customer</button>
                        @else
                            <button type="button" wire:click="handOver({{ $pending['voucher_id'] }})" wire:loading.attr="disabled" class="btn-primary mt-4 w-full !py-3.5 text-lg">
                                <i data-lucide="check" class="h-5 w-5"></i> Hand over
                            </button>
                            <button type="button" wire:click="cancel" class="mt-1 min-h-11 w-full text-sm font-bold text-muted hover:text-heading">Cancel</button>
                        @endif
                    </div>
                </div>
            @endif

            <div wire:key="scan-box" @class(['glass p-5' => ! $pending, 'border-t border-line bg-night-900/60 px-5 py-4' => $canScanItem, 'hidden' => $pending && ! $canScanItem])>
                <label for="claim-code" @class(['mb-3 block font-display font-bold text-heading', 'text-lg' => ! $pending, 'text-sm' => $pending])>
                    {{ $canScanItem ? 'Or scan the barcode on the item (optional)' : "Scan the customer's QR code" }}
                </label>
                {{-- Hardware scanners act as a keyboard: with this field focused, a
                     scan types the code + Enter and submits the form. --}}
                <form wire:submit="scan" @class(['flex gap-3', 'flex-col sm:flex-row' => ! $pending])>
                    <input
                        type="text"
                        id="claim-code"
                        wire:model="codeInput"
                        autofocus
                        autocomplete="off"
                        placeholder="{{ $canScanItem ? 'Item barcode' : 'Scan or type the code' }}"
                        @class(['field min-w-0 flex-1 font-bold uppercase tracking-wider placeholder:font-semibold placeholder:normal-case placeholder:tracking-normal', '!py-4 text-xl placeholder:text-base' => ! $pending])
                    >
                    <button type="submit" @class(['whitespace-nowrap', 'btn-primary' => ! $pending, 'btn-ghost' => $pending])>{{ $canScanItem ? 'Check' : 'Look up' }}</button>
                </form>

                <div class="mt-4" wire:ignore>
                    <button type="button" id="claim-scanner-toggle" class="btn-ghost text-sm">Scan with camera</button>
                    <div id="claim-scanner-frame" class="mt-3 hidden max-w-sm overflow-hidden rounded-xl border-2 border-gold-500">
                        <div id="claim-scanner-region" class="origin-top-left"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Shown for a moment, then gone by itself. It never takes the focus, so the
         next customer can be scanned straight away. --}}
    @if ($done)
        <div wire:key="done-{{ $done['key'] }}" x-data="{ show: true }" x-init="setTimeout(() => show = false, 2600)" x-show="show"
             x-transition.opacity.duration.250ms x-on:click="show = false" class="redeem-overlay" aria-hidden="true">
            <div class="redeem-popup redeem-popup-done text-center">
                <div class="win-burst redeem-hero !py-8">
                    <span class="redeem-seal redeem-seal-pop border-success-line bg-success-soft text-success">
                        <svg viewBox="0 0 24 24" class="h-11 w-11" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path class="redeem-tick" pathLength="1" d="M20 6 9 17l-5-5"/></svg>
                    </span>
                    <p class="text-gold-foil mt-3 font-display text-3xl font-black italic">Redeemed!</p>
                </div>
                <div class="flex items-center justify-center gap-4 p-5">
                    <img src="{{ $done['image'] }}" alt="" class="h-14 w-20 shrink-0 object-contain">
                    <div class="text-left">
                        <p class="font-display text-lg leading-snug font-bold text-heading">{{ $done['prize'] }}</p>
                        <p class="text-sm text-body">Give the prize to the customer.</p>
                    </div>
                </div>
            </div>
        </div>
    @endif

    @vite(['resources/js/admin/claim-scanner.js'])
</div>
