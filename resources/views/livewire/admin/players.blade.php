<div>
    <x-admin.page-header title="Players" subtitle="Registered participants and their form responses.">
        <input type="search" wire:model.live.debounce.400ms="search" aria-label="Search players" placeholder="Search email or name…" class="field !py-2 text-sm sm:w-64">
    </x-admin.page-header>

    {{-- Bulk selection + export toolbar --}}
    @php
        $exportParams = $selectAllMatching
            ? array_filter(['all' => 1, 'search' => $search])
            : ['ids' => implode(',', $selected)];
        $canExport = $selectAllMatching || count($selected) > 0;
    @endphp
    <div class="mb-3 flex flex-wrap items-center gap-3">
        <div class="text-sm font-semibold text-muted">
            @if ($selectAllMatching)
                All {{ $total }} players selected
            @elseif (count($selected))
                {{ count($selected) }} selected
            @else
                Tick players, or use the header box to select all {{ $total }}.
            @endif
        </div>
        <div class="ml-auto flex items-center gap-2">
            @if ($canExport)
                <button wire:click="clearSelection" class="btn-ghost !py-2 text-xs">Clear</button>
            @endif
            <a href="{{ $canExport ? route('admin.players.export', $exportParams) : '#' }}"
               @class(['btn-primary !py-2 text-xs', 'pointer-events-none opacity-50' => ! $canExport])>
                <i data-lucide="download" class="h-4 w-4"></i> Export CSV
            </a>
        </div>
    </div>

    <div class="glass overflow-hidden rounded-2xl">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-line text-xs text-muted">
                    <tr>
                        <th class="w-10 px-4 py-3">
                            <input type="checkbox" wire:model.live="selectAllMatching"
                                   aria-label="Select all {{ $total }} players matching the search"
                                   class="h-4 w-4 rounded accent-gold-500">
                        </th>
                        <th class="px-4 py-3">Email</th>
                        <th class="px-4 py-3">Verified</th>
                        <th class="px-4 py-3">Form</th>
                        <th class="px-4 py-3">Spins</th>
                        <th class="px-4 py-3">Last spin</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse ($players as $player)
                        <tr class="hover:bg-raised">
                            <td class="px-4 py-3">
                                @if ($selectAllMatching)
                                    <input type="checkbox" checked disabled class="h-4 w-4 rounded accent-gold-500 opacity-60">
                                @else
                                    <input type="checkbox" value="{{ $player->id }}" aria-label="Select {{ $player->email }}" wire:model.live="selected" class="h-4 w-4 rounded accent-gold-500">
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-semibold text-heading">{{ $player->email }}</div>
                                @if ($player->display_name)
                                    <div class="text-xs text-muted">{{ $player->display_name }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                @if ($player->otp_verified && $player->email_verified_at)
                                    <span class="pill bg-success-soft text-success ring-1 ring-success-line">Verified</span>
                                @else
                                    <span class="pill bg-raised text-body">Unverified</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-muted">
                                @if ($player->form_completed_at)
                                    <i data-lucide="check" class="h-4 w-4 text-success"></i><span class="sr-only">Completed</span>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-muted">{{ $player->spin_sessions_count }}</td>
                            <td class="px-4 py-3 text-xs text-muted">
                                {{ $player->last_spin_at?->diffForHumans() ?? 'Never' }}
                            </td>
                            <td class="px-4 py-3">
                                @if ($player->isBlocked())
                                    <span class="pill bg-danger-soft text-danger ring-1 ring-danger-line">Blocked</span>
                                @elseif ($player->isOnline())
                                    <span class="pill bg-success-soft text-success ring-1 ring-success-line">
                                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-400"></span> Online
                                    </span>
                                @else
                                    <span class="text-xs text-muted">{{ $player->last_seen_at?->diffForHumans() ?? 'Offline' }}</span>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex items-center justify-end gap-2">
                                    <button wire:click="view({{ $player->id }})" class="row-action text-info hover:text-info">View</button>
                                    <button wire:click="toggleBlock({{ $player->id }})"
                                            data-swal-confirm-title="{{ $player->isBlocked() ? 'Unblock player?' : 'Block player?' }}"
                                            data-swal-confirm="{{ $player->isBlocked() ? 'Allow this player to spin again?' : 'Block this player from spinning?' }}"
                                            data-swal-confirm-button="{{ $player->isBlocked() ? 'Unblock' : 'Block' }}"
                                            data-swal-confirm-tone="{{ $player->isBlocked() ? 'primary' : 'danger' }}"
                                            class="row-action {{ $player->isBlocked() ? 'text-success hover:text-success' : 'text-danger hover:text-danger' }}">
                                        {{ $player->isBlocked() ? 'Unblock' : 'Block' }}
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="px-4 py-10 text-center text-muted">No players found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-4">
        {{ $players->links() }}
    </div>

    <x-admin.modal :show="$showModal" :title="'Player details'">
        @if ($viewingPlayer)
            <div class="space-y-5">
                <div class="grid grid-cols-2 gap-4 text-sm">
                    <div>
                        <div class="label">Email</div>
                        <div class="text-heading">{{ $viewingPlayer->email }}</div>
                    </div>
                    <div>
                        <div class="label">Display name</div>
                        <div class="text-muted">{{ $viewingPlayer->display_name ?: '—' }}</div>
                    </div>
                    <div>
                        <div class="label">Verification</div>
                        @if ($viewingPlayer->otp_verified && $viewingPlayer->email_verified_at)
                            <span class="pill bg-success-soft text-success ring-1 ring-success-line">Verified</span>
                            <div class="mt-1 text-xs text-muted">{{ $viewingPlayer->email_verified_at->format('M j, Y g:i A') }}</div>
                        @else
                            <span class="pill bg-raised text-body">Unverified</span>
                        @endif
                    </div>
                    <div>
                        <div class="label">Form completed</div>
                        <div class="text-muted">{{ $viewingPlayer->form_completed_at?->format('M j, Y g:i A') ?? '—' }}</div>
                    </div>
                    <div>
                        <div class="label">Total spins</div>
                        <div class="text-muted">{{ $viewingPlayer->spin_sessions_count }}</div>
                    </div>
                </div>

                @php($response = $viewingPlayer->formResponses->first())
                <div>
                    <div class="label mb-2">Form response</div>
                    @if ($response && ! empty($response->responses))
                        <div class="glass rounded-xl p-3 text-sm">
                            @if ($response->campaign)
                                <div class="mb-2 text-xs text-muted">{{ $response->campaign->name }}</div>
                            @endif
                            <dl class="space-y-1.5">
                                @foreach ($response->responses as $key => $value)
                                    <div class="flex gap-3">
                                        <dt class="w-40 shrink-0 text-muted">{{ $key }}</dt>
                                        <dd class="text-heading">{{ is_array($value) ? implode(', ', $value) : $value }}</dd>
                                    </div>
                                @endforeach
                            </dl>
                        </div>
                    @else
                        <p class="text-sm text-muted">No form response submitted.</p>
                    @endif
                </div>

                <div>
                    <div class="label mb-2">Recent spins</div>
                    @if ($viewingPlayer->spinSessions->isNotEmpty())
                        <div class="glass rounded-xl">
                            <table class="w-full text-left text-xs">
                                <thead class="border-b border-line uppercase tracking-wider text-muted">
                                    <tr>
                                        <th class="px-3 py-2">#</th>
                                        <th class="px-3 py-2">Status</th>
                                        <th class="px-3 py-2">Started</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-line">
                                    @foreach ($viewingPlayer->spinSessions as $session)
                                        <tr>
                                            <td class="px-3 py-2 text-muted">{{ $session->id }}</td>
                                            <td class="px-3 py-2 text-muted">{{ ucfirst($session->status) }}</td>
                                            <td class="px-3 py-2 text-muted">{{ $session->started_at?->format('M j, Y g:i A') ?? '—' }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <p class="text-sm text-muted">No spins yet.</p>
                    @endif
                </div>

                <div class="flex justify-end pt-1">
                    <button type="button" wire:click="$set('showModal', false)" class="btn-ghost !py-2 text-sm">Close</button>
                </div>
            </div>
        @endif
    </x-admin.modal>
</div>
