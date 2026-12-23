<div>
    <x-admin.page-header title="Spin History" subtitle="Every spin session across your campaigns.">
        <a href="{{ route('admin.spins.export', ['search' => $search, 'campaign_id' => $campaignId, 'prize_id' => $prizeId, 'status' => $status]) }}" class="btn-primary !py-2 text-sm">Export CSV</a>
    </x-admin.page-header>

    <div class="glass mb-5 rounded-2xl p-4">
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <div>
                <label class="label" for="spins-search">Search</label>
                <input id="spins-search" type="text" wire:model.live.debounce.400ms="search" placeholder="Player email or name…" class="field">
            </div>
            <div>
                <label class="label" for="spins-campaignId">Campaign</label>
                <select id="spins-campaignId" wire:model.live="campaignId" class="field">
                    <option value="">All campaigns</option>
                    @foreach ($campaigns as $campaign)
                        <option value="{{ $campaign->id }}">{{ $campaign->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="label" for="spins-prizeId">Prize</label>
                <select id="spins-prizeId" wire:model.live="prizeId" class="field">
                    <option value="">All prizes</option>
                    @foreach ($prizes as $prize)
                        <option value="{{ $prize->id }}">{{ $prize->name }}@if ($showPrizeCampaign && $prize->campaign) · {{ $prize->campaign->name }}@endif</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="label" for="spins-status">Status</label>
                <select id="spins-status" wire:model.live="status" class="field">
                    <option value="">All statuses</option>
                    @foreach ($statuses as $s)
                        <option value="{{ $s }}">{{ ucfirst($s) }}</option>
                    @endforeach
                </select>
            </div>
        </div>
    </div>

    <div class="glass overflow-hidden rounded-2xl">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-line text-xs text-muted">
                    <tr>
                        <th class="px-4 py-3">ID</th>
                        <th class="px-4 py-3">Campaign</th>
                        <th class="px-4 py-3">Player</th>
                        <th class="px-4 py-3">Invoice</th>
                        <th class="px-4 py-3">Prize</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Started</th>
                        <th class="px-4 py-3">Completed</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse ($spins as $spin)
                        <tr class="hover:bg-raised">
                            <td class="px-4 py-3 font-mono text-xs text-muted">#{{ $spin->id }}</td>
                            <td class="px-4 py-3 text-muted">{{ $spin->campaign?->name ?? '—' }}</td>
                            <td class="px-4 py-3">
                                <div class="font-semibold text-heading">{{ $spin->player?->email ?? '—' }}</div>
                                @if ($spin->player?->display_name)
                                    <div class="text-xs text-muted">{{ $spin->player->display_name }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-3 font-mono text-xs text-heading">{{ $spin->invoice?->invoice_number ?? '—' }}</td>
                            <td class="px-4 py-3">
                                @if ($spin->prize)
                                    <div class="flex items-center gap-2">
                                        <span class="text-muted">{{ $spin->prize->name }}</span>
                                        <x-rarity-badge :rarity="$spin->prize->rarity" />
                                    </div>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                @php
                                    $statusStyles = [
                                        'completed' => 'bg-success-soft text-success ring-1 ring-success-line',
                                        'active' => 'bg-warn-soft text-warn ring-1 ring-warn-line',
                                        'expired' => 'bg-danger-soft text-danger ring-1 ring-danger-line',
                                        'failed' => 'bg-danger-soft text-danger ring-1 ring-danger-line',
                                        'pending' => 'bg-raised text-body ring-1 ring-line',
                                    ];
                                    $statusCls = $statusStyles[$spin->status] ?? $statusStyles['pending'];
                                @endphp
                                <span class="pill {{ $statusCls }}">{{ ucfirst($spin->status) }}</span>
                            </td>
                            <td class="px-4 py-3 text-xs text-muted">{{ $spin->started_at?->format('M j, Y H:i') ?? '—' }}</td>
                            <td class="px-4 py-3 text-xs text-muted">{{ $spin->completed_at?->format('M j, Y H:i') ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="px-4 py-10 text-center text-muted">No spins match your filters.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-4">
        {{ $spins->links() }}
    </div>
</div>
