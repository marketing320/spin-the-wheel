<div>
    <x-admin.page-header title="Stock" subtitle="Vouchers and physical items: what is left, what was won, and what was redeemed.">
        @if ($items->contains(fn ($item) => ! $item['prize']->isVoucher()))
            <a href="{{ route('admin.stock.labels') }}" target="_blank" class="btn-ghost !py-2 text-sm"><i data-lucide="printer" class="h-4 w-4"></i> Print barcodes</a>
        @endif
        @if ($isAdmin && $campaign)
            <a href="{{ route('admin.stock.export') }}" class="btn-primary !py-2 text-sm"><i data-lucide="download" class="h-4 w-4"></i> Export CSV</a>
        @endif
    </x-admin.page-header>

    @if ($items->isEmpty())
        <div class="glass p-8 text-center text-body">{{ $campaign ? 'This campaign has no prizes.' : 'There is no active campaign.' }}</div>
    @else
        <div class="glass mb-5 overflow-hidden rounded-2xl">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-line text-xs text-muted">
                        <tr>
                            <th class="px-4 py-3">Prize</th>
                            <th class="px-4 py-3">In stock</th>
                            <th class="px-4 py-3">Left to win</th>
                            <th class="px-4 py-3">Won, not redeemed</th>
                            <th class="px-4 py-3">Expired</th>
                            <th class="px-4 py-3">Redeemed</th>
                            <th class="px-4 py-3">Barcode</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($items as $item)
                            @php $prize = $item['prize']; @endphp
                            <tr wire:key="item-{{ $prize->id }}">
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-3">
                                        <img src="{{ $prize->pictureUrl() }}" alt="" class="h-10 w-12 shrink-0 object-contain">
                                        <div>
                                            <div class="font-semibold text-heading">{{ $prize->name }}</div>
                                            <div class="text-xs text-muted">{{ $prize->isVoucher() ? 'Voucher' : 'Physical item' }}</div>
                                            @unless ($prize->is_active)<div class="text-xs text-warn">Off: can't be won</div>@endunless
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3 font-display text-xl font-bold text-gold-200">{{ $item['in_stock'] ?? 'Not tracked' }}</td>
                                <td class="px-4 py-3 text-body">{{ $item['to_win'] ?? 'Unlimited' }}</td>
                                <td class="px-4 py-3 text-body">{{ $item['won'] }}</td>
                                <td class="px-4 py-3 text-body">{{ $item['expired'] }}</td>
                                <td class="px-4 py-3 text-body">{{ $item['redeemed'] }}</td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    @if ($prize->isVoucher())
                                        <span class="text-muted">Not needed</span>
                                    @else
                                    <div class="font-mono text-body">{{ $prize->itemCode() }}</div>
                                    <a href="{{ route('admin.stock.labels', ['prize' => $prize->id]) }}" target="_blank" class="inline-flex min-h-8 items-center text-xs font-bold text-info hover:underline">Print label sheet</a>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <p class="border-t border-line px-4 py-3 text-sm text-muted">Winning takes a prize off the wheel (Left to win). Redeeming it takes it out of stock (In stock).</p>
        </div>

        <form wire:submit="receive" class="glass mb-5 p-5">
            <h2 class="font-display text-lg font-bold text-heading">Stock in</h2>
            <p class="mt-1 text-sm text-body">Add new vouchers or items. They can be won on the wheel straight away.</p>
            <div class="mt-4 grid gap-4 sm:grid-cols-[2fr_1fr_2fr_auto] sm:items-start">
                <div>
                    <label class="label" for="stock-item">Prize</label>
                    <select id="stock-item" wire:model="prizeId" class="field">
                        <option value="">Choose a prize</option>
                        @foreach ($items as $item)
                            <option value="{{ $item['prize']->id }}">{{ $item['prize']->name }}</option>
                        @endforeach
                    </select>
                    @error('prizeId') <p role="alert" class="field-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="label" for="stock-quantity">Quantity added</label>
                    <input id="stock-quantity" type="number" inputmode="numeric" min="1" max="{{ \App\Services\StockService::MAX_RECEIVE }}" wire:model="quantity" class="field" placeholder="50">
                    @error('quantity') <p role="alert" class="field-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="label" for="stock-note">Note <span class="text-muted">(optional)</span></label>
                    <input id="stock-note" type="text" maxlength="255" wire:model="note" class="field" placeholder="Delivery from HQ">
                    @error('note') <p role="alert" class="field-error">{{ $message }}</p> @enderror
                </div>
                <button type="submit" wire:loading.attr="disabled" wire:target="receive" class="btn-primary sm:mt-6">Add stock</button>
            </div>
        </form>

        <h2 class="mb-3 font-display text-lg font-bold text-heading">History</h2>
        <div class="glass overflow-hidden rounded-2xl">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-line text-xs text-muted">
                        <tr>
                            <th class="px-4 py-3">Time</th>
                            <th class="px-4 py-3">Prize</th>
                            <th class="px-4 py-3">Change</th>
                            <th class="px-4 py-3">Type</th>
                            <th class="px-4 py-3">Staff</th>
                            <th class="px-4 py-3">Details</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @forelse ($movements as $m)
                            <tr wire:key="movement-{{ $m->id }}">
                                <td class="px-4 py-3 whitespace-nowrap text-muted">{{ $m->created_at->format('M j, Y g:i A') }}</td>
                                <td class="px-4 py-3 font-semibold text-heading">{{ $m->item_name }}</td>
                                <td @class(['px-4 py-3 font-display text-base font-bold', 'text-success' => $m->quantity > 0, 'text-danger' => $m->quantity < 0])>{{ $m->quantity > 0 ? '+' : '−' }}{{ abs($m->quantity) }}</td>
                                <td class="px-4 py-3 text-body">{{ $m->typeLabel() }}</td>
                                <td class="px-4 py-3 text-body">{{ $m->user?->name ?? '—' }}</td>
                                <td class="px-4 py-3 text-muted">
                                    @if ($m->voucher)<span class="font-mono">{{ $m->voucher->code }}</span>@endif
                                    {{ $m->note }}
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-4 py-10 text-center text-muted">Nothing has moved yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        <div class="mt-4">{{ $movements->links() }}</div>
    @endif
</div>
