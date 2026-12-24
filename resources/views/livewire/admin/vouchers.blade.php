<div>
    <x-admin.page-header title="Prize Codes" subtitle="Every winner's code, who redeemed it and when, and expired prizes to put back on the wheel.">
        <input type="search" wire:model.live.debounce.400ms="search" aria-label="Search prize codes" placeholder="Search code, prize or customer…" class="field !py-2 text-sm sm:w-64">
        @if ($isAdmin)
            @if ($counts['expired'] > 0)
                <button wire:click="rotateAllExpired"
                        data-swal-confirm-title="Rotate expired prizes?"
                        data-swal-confirm="Rotate all {{ $counts['expired'] }} expired prize(s) back onto the wheel? Their prize stock and odds will be restored."
                        data-swal-confirm-button="Rotate all"
                        data-swal-confirm-tone="primary"
                        class="btn-ghost !py-2 text-sm">
                    <i data-lucide="rotate-ccw" class="h-4 w-4"></i> Rotate expired ({{ $counts['expired'] }})
                </button>
            @endif
            <a href="{{ route('admin.vouchers.export', $exportParams) }}" class="btn-primary !py-2 text-sm">
                <i data-lucide="download" class="h-4 w-4"></i> Export CSV
            </a>
        @endif
    </x-admin.page-header>

    {{-- Status tabs --}}
    @php
        $tabs = [
            'all' => 'All',
            'pending' => 'Active',
            'redeemed' => 'Redeemed',
            'expired' => 'Expired',
            'rotated' => 'Rotated',
        ];
    @endphp
    <div class="mb-4 flex flex-wrap gap-2">
        @foreach ($tabs as $key => $label)
            <button wire:click="setFilter('{{ $key }}')" aria-pressed="{{ $filter === $key ? 'true' : 'false' }}" @class([
                'inline-flex min-h-10 items-center gap-2 rounded-lg border-2 px-3 py-1.5 text-sm font-bold transition-colors',
                'border-gold-500 bg-raised text-gold-200' => $filter === $key,
                'border-line bg-panel text-body hover:border-gold-500' => $filter !== $key,
            ])>
                {{ $label }}
                <span class="rounded-full bg-night-900 px-2 py-0.5 text-xs text-muted">{{ $counts[$key] }}</span>
            </button>
        @endforeach
    </div>

    <div class="glass overflow-hidden rounded-2xl">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-line text-xs text-muted">
                    <tr>
                        <th class="px-4 py-3">Code</th>
                        <th class="px-4 py-3">Prize</th>
                        <th class="px-4 py-3">Customer</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Expires</th>
                        <th class="px-4 py-3">Redeemed</th>
                        @if ($isAdmin)<th class="px-4 py-3 text-right">Actions</th>@endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse ($vouchers as $v)
                        @php
                            $status = $v->displayStatus();
                            $email = $isAdmin ? $v->player?->email : \App\Support\PrivacyMask::reveal3($v->player?->email);
                            $name = $isAdmin ? $v->player?->display_name : \App\Support\PrivacyMask::reveal3($v->player?->display_name);
                        @endphp
                        <tr class="hover:bg-raised">
                            <td class="px-4 py-3 font-mono text-base font-bold tracking-wider whitespace-nowrap text-heading">{{ $v->code }}</td>
                            <td class="px-4 py-3">
                                <div class="font-semibold text-heading">{{ $v->prize?->name ?? '—' }}</div>
                                <div class="text-xs text-muted">{{ ucfirst($v->prize?->rarity ?? '') }} · {{ $v->prize?->isVoucher() ? 'Voucher' : 'Physical item' }}</div>
                            </td>
                            <td class="px-4 py-3">
                                <div class="text-body">{{ $email ?: '—' }}</div>
                                @if ($name)<div class="text-xs text-muted">{{ $name }}</div>@endif
                            </td>
                            <td class="px-4 py-3">
                                @switch($status)
                                    @case('redeemed')
                                        <span class="pill bg-success-soft text-success ring-1 ring-success-line">Redeemed</span>
                                        @break
                                    @case('rotated')
                                        <span class="pill bg-info-soft text-info ring-1 ring-info-line">Rotated</span>
                                        @break
                                    @case('expired')
                                        <span class="pill bg-danger-soft text-danger ring-1 ring-danger-line">Expired</span>
                                        @break
                                    @default
                                        <span class="pill bg-warn-soft text-warn ring-1 ring-warn-line">Active</span>
                                @endswitch
                            </td>
                            <td class="px-4 py-3 text-xs text-muted">{{ $v->expires_at?->format('M j, Y g:i A') ?? '—' }}</td>
                            <td class="px-4 py-3 text-xs text-muted">
                                @if ($v->redeemed_at)
                                    <div class="text-body">{{ $v->redeemed_at->format('M j, Y g:i A') }}</div>
                                    <div>by {{ $v->redeemedByUser?->name ?? 'Unknown' }}</div>
                                @else
                                    —
                                @endif
                                @if ($undo = collect($v->undo_log)->last())
                                    <div class="mt-1 text-warn">Undone {{ \Illuminate\Support\Carbon::parse($undo['undone_at'])->format('M j, g:i A') }} by {{ $undo['undone_by'] }}</div>
                                @endif
                            </td>
                            @if ($isAdmin)
                                <td class="px-4 py-3">
                                    <div class="flex items-center justify-end gap-2">
                                        @if ($status === 'expired')
                                            <button wire:click="rotate({{ $v->id }})"
                                                    data-swal-confirm-title="Rotate prize?"
                                                    data-swal-confirm="Rotate {{ $v->code }} back onto the wheel? Its prize stock and odds will be restored."
                                                    data-swal-confirm-button="Rotate"
                                                    data-swal-confirm-tone="primary"
                                                    class="row-action text-info hover:text-info">
                                                Rotate to wheel
                                            </button>
                                        @elseif ($status === 'redeemed')
                                            <button wire:click="undo({{ $v->id }})"
                                                    data-swal-confirm-title="Undo this redemption?"
                                                    data-swal-confirm="Only undo if the customer does not have the prize. Their code {{ $v->code }} will work again."
                                                    data-swal-confirm-button="Undo"
                                                    class="row-action text-danger hover:text-danger">
                                                Undo
                                            </button>
                                        @else
                                            <span class="text-xs text-muted">—</span>
                                        @endif
                                    </div>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr><td colspan="{{ $isAdmin ? 7 : 6 }}" class="px-4 py-10 text-center text-muted">No prize codes found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-4">
        {{ $vouchers->links() }}
    </div>
</div>
