@props(['result', 'muted' => false])
{{-- One win: image, name, rarity, date and (for used-up vouchers) its status. --}}
@php $prize = $result->prize; $voucher = $result->voucher; @endphp
<div class="flex items-center gap-3">
    <div @class(['grid h-14 w-14 shrink-0 place-items-center overflow-hidden rounded-xl border-2 border-slate-900', 'opacity-60 grayscale' => $muted])
         style="background: {{ $prize?->displayColor() ?? '#0e75bc' }}">
        @if ($prize?->imageUrl())
            <img src="{{ $prize->imageUrl() }}" alt="" class="h-full w-full object-cover">
        @else
            <i data-lucide="gift" class="h-7 w-7 text-white"></i>
        @endif
    </div>
    <div class="min-w-0 flex-1">
        <div class="font-display text-sm font-bold leading-snug text-slate-900 [overflow-wrap:anywhere]">{{ $prize?->name ?? 'Prize' }}</div>
        <div class="mt-1.5 text-sm text-slate-600">
            {{ $result->created_at?->format('M j, Y g:i A') }}
            @if ($muted && $voucher)<span class="block text-xs">{{ $voucher->code }}</span>@endif
        </div>
    </div>
    @if ($muted && $voucher)
        <span @class(['pill shrink-0 ring-1', 'bg-emerald-50 text-emerald-800 ring-emerald-300' => $voucher->isRedeemed(), 'bg-rose-50 text-rose-700 ring-rose-300' => ! $voucher->isRedeemed()])>{{ $voucher->isRedeemed() ? 'Redeemed' : 'Expired' }}</span>
    @elseif ($prize)
        <x-rarity-badge :rarity="$prize->rarity" class="shrink-0" />
    @endif
</div>
