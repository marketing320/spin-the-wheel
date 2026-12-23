<?php

namespace App\Livewire\Player;

use App\Models\Voucher;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * "My Prizes" — a logged-in player's own spin history, including any
 * vouchers (code/QR/barcode/status/expiry) they've won.
 */
#[Layout('components.layouts.app')]
class PastPrizes extends Component
{
    use WithPagination;

    public function render()
    {
        $player = Auth::guard('player')->user();

        // Vouchers that can still be used come first and are never paginated
        // away; mirrors Voucher::isRedeemable().
        $redeemable = fn ($query) => $query
            ->where('status', Voucher::STATUS_PENDING)
            ->whereNull('redeemed_at')
            ->where('expires_at', '>', now());

        $ready = $player->spinResults()
            ->with(['prize', 'voucher'])
            ->whereHas('voucher', $redeemable)
            ->latest()
            ->get();

        $results = $player->spinResults()
            ->with(['prize', 'voucher'])
            ->whereDoesntHave('voucher', $redeemable)
            ->latest()
            ->paginate(10);

        return view('livewire.player.past-prizes', [
            'ready' => $ready,
            'results' => $results,
        ]);
    }
}
