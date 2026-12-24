@props(['result', 'muted' => false])
{{-- One win: image, name, rarity, date and (for used-up vouchers) its status. --}}
@php $prize = $result->prize; $voucher = $result->voucher; @endphp
<div class="flex items-center gap-3">
    <div @class(['flex h-14 w-16 shrink-0 items-center justify-center overflow-hidden rounded-xl border border-line bg-night-900 p-1.5', 'opacity-60 grayscale' => $muted])>
        @if ($prize)
            <img src="{{ $prize->pictureUrl() }}" alt="" class="h-full w-full object-contain">
        @else
            <i data-lucide="gift" class="h-7 w-7 text-gold-300"></i>
        @endif
    </div>
    <div class="min-w-0 flex-1">
        <div class="font-display text-base font-bold leading-snug text-heading [overflow-wrap:anywhere]">{{ $prize?->name ?? 'Prize' }}</div>
        <div class="mt-1.5 text-sm text-muted">
            {{ $result->created_at?->format('M j, Y g:i A') }}
            @if ($muted && $voucher)<span class="block text-xs">{{ $voucher->code }}</span>@endif
        </div>
    </div>
    @if ($muted && $voucher)
        <span @class(['pill shrink-0 ring-1', 'bg-success-soft text-success ring-success-line' => $voucher->isRedeemed(), 'bg-danger-soft text-danger ring-danger-line' => ! $voucher->isRedeemed()])>{{ $voucher->isRedeemed() ? ($prize?->isVoucher() ? 'Redeemed' : 'Collected') : 'Expired' }}</span>
    @elseif ($prize)
        <x-rarity-badge :rarity="$prize->rarity" class="shrink-0" />
    @endif
</div>
