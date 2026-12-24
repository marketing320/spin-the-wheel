<div x-data x-on:code-scanned.window="$wire.set('codeInput', $event.detail.code, false); $wire.call('scan')">
    <x-admin.page-header title="Claim Prize" subtitle="Scan the customer's QR code. For a physical prize, scan the item too." />

    @if ($error)
        <div role="alert" class="mb-4 max-w-3xl rounded-xl border-2 border-danger-line bg-danger-soft px-4 py-3 text-base font-bold text-danger">
            {{ $error }}
        </div>
    @elseif ($success)
        <div role="status" class="mb-4 flex max-w-3xl items-center gap-3 rounded-xl border-2 border-success-line bg-success-soft px-4 py-3 text-base font-bold text-success">
            <i data-lucide="circle-check" class="h-6 w-6 shrink-0"></i> {{ $success }}
        </div>
    @endif

    @if ($pending && ! $pending['redeemable'])
        <div role="alert" class="mb-4 max-w-3xl rounded-xl border-2 border-danger-line bg-danger-soft px-4 py-4 text-danger">
            <div class="font-display text-xl font-bold">{{ $pending['status'] === 'redeemed' ? 'Already claimed. Do not hand out.' : 'Expired. Do not hand out.' }}</div>
            <p class="mt-1 text-base font-semibold">
                @if ($pending['claimed_at'])
                    Claimed on {{ $pending['claimed_at'] }}{{ $pending['claimed_by'] ? ' with '.$pending['claimed_by'] : '' }}.
                @elseif ($pending['status'] !== 'redeemed')
                    This code stopped working on {{ $pending['expires_at_human'] }}.
                @endif
            </p>
        </div>
    @endif

    {{-- Kept in the page at every step, so the camera can stay on between the
         customer's code and the item. --}}
    <div @class(['glass mb-4 max-w-3xl p-5', 'hidden' => $pending && ! $needsItem])>
        <label for="claim-code" class="mb-3 block font-display text-lg font-bold text-heading">
            {{ $needsItem ? "Step 2 of 2: Scan the {$pending['prize_name']}" : "Step 1: Scan the customer's QR code" }}
        </label>
        @if ($needsItem && $pending['staff_redemption_reminder'])
            <p class="mb-3 flex items-start gap-2 rounded-xl border-2 border-warn-line bg-warn-soft p-3 text-base font-bold text-warn"><i data-lucide="triangle-alert" class="mt-1 h-4 w-4 shrink-0"></i> {{ $pending['staff_redemption_reminder'] }}</p>
        @endif
        {{-- Hardware scanners act as a keyboard: with this field focused, a scan
             types the code + Enter and submits the form. --}}
        <form wire:submit="scan" class="flex flex-col gap-3 sm:flex-row">
            <input
                type="text"
                id="claim-code"
                wire:model="codeInput"
                autofocus
                autocomplete="off"
                placeholder="{{ $needsItem ? 'Scan or type the barcode on the item' : 'Scan or type the code' }}"
                class="field flex-1 !py-4 text-xl font-bold uppercase tracking-wider placeholder:text-base placeholder:font-semibold placeholder:normal-case placeholder:tracking-normal"
            >
            <button type="submit" class="btn-primary whitespace-nowrap">{{ $needsItem ? 'Hand over' : 'Look up' }}</button>
        </form>

        <div class="mt-4 border-t-2 border-line pt-4" wire:ignore>
            <button type="button" id="claim-scanner-toggle" class="btn-ghost text-sm">Scan with camera</button>
            <div id="claim-scanner-frame" class="mt-3 hidden max-w-sm overflow-hidden rounded-xl border-2 border-gold-500">
                <div id="claim-scanner-region" class="origin-top-left"></div>
            </div>
        </div>
    </div>

    @if ($pending)
        <div class="card max-w-3xl" wire:key="pending-{{ $pending['voucher_id'] }}"
             x-data="{
                expiresAt: new Date(@js($pending['expires_at'])).getTime(),
                remaining: '',
                tick() {
                    if (!document.body.contains(this.$el)) { clearInterval(this.intervalId); return; }
                    const diff = this.expiresAt - Date.now();
                    if (diff <= 0) { this.remaining = 'Expired'; clearInterval(this.intervalId); return; }
                    const h = Math.floor(diff / 3600000);
                    const m = Math.floor((diff % 3600000) / 60000);
                    const s = Math.floor((diff % 60000) / 1000);
                    this.remaining = String(h).padStart(2, '0') + ':' + String(m).padStart(2, '0') + ':' + String(s).padStart(2, '0');
                },
                intervalId: null,
             }"
             x-init="tick(); intervalId = setInterval(() => tick(), 1000)">
            <div class="flex items-center gap-4">
                <div class="flex h-16 w-16 shrink-0 items-center justify-center overflow-hidden rounded-xl border-2 border-gold-500 bg-raised">
                    @if ($pending['prize_image'])
                        <img src="{{ $pending['prize_image'] }}" alt="" class="h-full w-full object-contain p-1">
                    @else
                        <i data-lucide="gift" class="h-8 w-8 text-muted"></i>
                    @endif
                </div>
                <div class="min-w-0 flex-1">
                    <div class="font-display text-xl font-bold leading-snug text-heading">{{ $pending['prize_name'] ?? 'Prize' }}</div>
                    <div class="mt-1 font-mono text-lg font-bold tracking-wider text-info">{{ $pending['code'] }}</div>
                </div>
                @if ($pending['status'] === 'redeemed')
                    <span class="pill bg-danger-soft text-danger ring-1 ring-danger-line">Already claimed</span>
                @elseif ($pending['status'] === 'expired')
                    <span class="pill bg-danger-soft text-danger ring-1 ring-danger-line">Expired</span>
                @else
                    <span class="pill bg-info-soft text-info ring-1 ring-info-line" x-text="remaining"></span>
                @endif
            </div>

            <div class="mt-5 grid grid-cols-1 gap-3 rounded-xl border-2 border-line bg-raised p-4 sm:grid-cols-3">
                <div>
                    <div class="label">Email</div>
                    <div class="text-sm font-semibold text-body">{{ $pending['masked_email'] ?? '—' }}</div>
                </div>
                <div>
                    <div class="label">Full name</div>
                    <div class="text-sm font-semibold text-body">{{ $pending['masked_full_name'] ?? '—' }}</div>
                </div>
                <div>
                    <div class="label">Phone</div>
                    <div class="text-sm font-semibold text-body">{{ $pending['masked_phone'] ?? '—' }}</div>
                </div>
                @if ($pending['invoice_number'])
                    <div>
                        <div class="label">Invoice number</div>
                        <div class="break-all font-mono text-base font-bold text-heading">{{ $pending['invoice_number'] }}</div>
                    </div>
                @endif
            </div>


            <div class="mt-5 flex justify-end gap-2">
                <button type="button" wire:click="cancel" class="btn-ghost">{{ $pending['redeemable'] ? 'Cancel' : 'Scan next customer' }}</button>
                @if ($pending['redeemable'] && ! $needsItem)
                    <button type="button" wire:click="confirmRedeem"
                            data-swal-confirm-title="Redeem voucher?"
                            data-swal-confirm="Redeem this voucher now? This can't be undone."
                            data-swal-confirm-button="Redeem"
                            data-swal-confirm-tone="primary"
                            class="btn-primary">
                        <i data-lucide="check" class="h-4 w-4"></i> Confirm Redeem
                    </button>
                @endif
            </div>
        </div>
    @endif

    @vite(['resources/js/admin/claim-scanner.js'])
</div>
