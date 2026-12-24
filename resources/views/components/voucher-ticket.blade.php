@props(['voucher'])
{{-- A win's one-time code, the same for vouchers and physical prizes. Kept in
     step with the counter by resources/js/prize-ticket.js, which swaps in
     voucher-ticket-body when staff redeem the code or it expires. --}}
<div {{ $attributes }} data-prize-ticket="{{ route('voucher.ticket', $voucher->code) }}" data-status="{{ $voucher->publicStatus() }}">
    <x-voucher-ticket-body :voucher="$voucher" />
</div>
