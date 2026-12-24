@props(['voucher'])
{{-- A win's one-time code. Usable ones show large scannable codes and a countdown. --}}
<div {{ $attributes->merge(['class' => 'ticket text-center']) }}>
    <div class="flex flex-wrap items-center justify-between gap-2">
        <span @class(['font-display text-lg font-bold tracking-wider', 'text-heading' => $voucher->isRedeemable(), 'text-muted line-through' => ! $voucher->isRedeemable()])>{{ $voucher->code }}</span>
        @if ($voucher->isRedeemed())
            <span class="pill bg-success-soft text-success ring-1 ring-success-line">{{ $voucher->prize?->isVoucher() ? 'Redeemed' : 'Collected' }}</span>
        @elseif ($voucher->isExpired())
            <span class="pill bg-danger-soft text-danger ring-1 ring-danger-line">Expired</span>
        @else
            <span class="pill bg-info-soft text-info ring-1 ring-info-line">Valid until {{ $voucher->expires_at->format('M j, g:i A') }}</span>
        @endif
    </div>

    @if ($voucher->isRedeemable())
        <img src="{{ route('voucher.qr', $voucher->code) }}" alt="QR code for {{ $voucher->code }}" width="176" height="176" class="mx-auto mt-4 h-44 w-44 rounded-lg bg-white p-2">
        <img src="{{ route('voucher.barcode', $voucher->code) }}" alt="Barcode for {{ $voucher->code }}" class="mx-auto mt-3 h-20 w-full max-w-72 rounded-lg bg-white px-5 py-2">
        <p class="mt-3 text-sm font-bold text-body">Show this to staff to get your prize.</p>

        {{-- "Xd Yh Zm" while more than a day remains, then a ticking HH:MM:SS. --}}
        <div class="mt-3 rounded-lg bg-raised px-3 py-2.5"
             x-data="{
                expiresAt: new Date(@js($voucher->expires_at->toIso8601String())).getTime(),
                remaining: '',
                expired: false,
                intervalId: null,
                tick() {
                    if (!document.body.contains(this.$el)) { clearInterval(this.intervalId); return; }
                    const diff = this.expiresAt - Date.now();
                    if (diff <= 0) { this.expired = true; clearInterval(this.intervalId); return; }
                    const total = Math.floor(diff / 1000);
                    const days = Math.floor(total / 86400);
                    const hours = Math.floor((total % 86400) / 3600);
                    const minutes = Math.floor((total % 3600) / 60);
                    const pad = (n) => String(n).padStart(2, '0');
                    this.remaining = days >= 1
                        ? `${days}d ${hours}h ${minutes}m`
                        : `${pad(hours)}:${pad(minutes)}:${pad(total % 60)}`;
                },
             }"
             x-init="tick(); intervalId = setInterval(() => tick(), 1000)">
            <div x-show="!expired">
                <div class="text-xs font-bold text-muted">Time remaining</div>
                <div class="mt-1 font-display text-2xl font-bold tabular-nums text-gold-300" x-text="remaining"></div>
            </div>
            <div x-show="expired" x-cloak class="font-display text-sm font-bold text-danger">Expired</div>
        </div>
    @endif
</div>
