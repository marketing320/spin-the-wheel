@props(['voucher'])
{{-- A won voucher. Redeemable ones show large scannable codes and a countdown. --}}
<div {{ $attributes->merge(['class' => 'ticket text-center']) }}>
    <div class="flex flex-wrap items-center justify-between gap-2">
        <span @class(['font-display text-sm font-bold tracking-wider', 'text-slate-900' => $voucher->isRedeemable(), 'text-slate-500 line-through' => ! $voucher->isRedeemable()])>{{ $voucher->code }}</span>
        @if ($voucher->isRedeemed())
            <span class="pill bg-emerald-50 text-emerald-800 ring-1 ring-emerald-300">Redeemed</span>
        @elseif ($voucher->isExpired())
            <span class="pill bg-rose-50 text-rose-700 ring-1 ring-rose-300">Expired</span>
        @else
            <span class="pill bg-brand-50 text-brand-700 ring-1 ring-brand-300">Valid until {{ $voucher->expires_at->format('M j, g:i A') }}</span>
        @endif
    </div>

    @if ($voucher->isRedeemable())
        <img src="{{ route('voucher.qr', $voucher->code) }}" alt="QR code for voucher {{ $voucher->code }}" width="176" height="176" class="mx-auto mt-4 h-44 w-44 rounded-lg border-2 border-slate-900 bg-white p-2">
        <img src="{{ route('voucher.barcode', $voucher->code) }}" alt="Barcode for voucher {{ $voucher->code }}" class="mx-auto mt-3 h-16 w-full max-w-64 bg-white">
        <p class="mt-3 text-sm font-bold text-slate-700">Show this to staff to redeem.</p>

        {{-- "Xd Yh Zm" while more than a day remains, then a ticking HH:MM:SS. --}}
        <div class="mt-3 rounded-lg bg-cherry-50 px-3 py-2.5"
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
                <div class="text-xs font-bold text-slate-600">Time remaining</div>
                <div class="mt-1 font-display text-lg font-bold tabular-nums text-cherry-700" x-text="remaining"></div>
            </div>
            <div x-show="expired" x-cloak class="font-display text-sm font-bold text-rose-700">Expired</div>
        </div>
    @endif
</div>
