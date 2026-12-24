<?php

namespace App\Services;

use App\Models\Campaign;
use App\Models\Prize;
use App\Models\StockMovement;
use App\Models\User;
use App\Models\Voucher;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Stock of every prize, vouchers and physical items alike. `inventory_quantity`
 * is what the wheel can still give away: it drops when a prize is won, not when
 * it is redeemed. So what is in stock is that plus every win not yet redeemed.
 */
class StockService
{
    public const MAX_RECEIVE = 10_000;

    /** Record new stock. The prizes can be won straight away. */
    public function receive(Prize $prize, int $quantity, User $staff, ?string $note = null): void
    {
        DB::transaction(function () use ($prize, $quantity, $staff, $note) {
            $locked = Prize::whereKey($prize->id)->lockForUpdate()->firstOrFail();
            $locked->restock($quantity);
            $this->log($locked, StockMovement::TYPE_IN, $quantity, $staff, $note);
        });
    }

    public function handOut(Voucher $voucher, Prize $prize, User $staff, ?string $note = null): void
    {
        $this->log($prize, StockMovement::TYPE_OUT, -1, $staff, $note, $voucher);
    }

    public function undoHandOut(Voucher $voucher, Prize $prize, User $admin): void
    {
        // One live handover per code is a database rule, so the undone one
        // keeps the code as text instead and frees the slot.
        $handOut = StockMovement::where('voucher_id', $voucher->id)->first();
        $handOut?->update(['voucher_id' => null, 'note' => "{$voucher->code} (undone later)"]);

        $this->log($prize, StockMovement::TYPE_UNDO, 1, $admin, $voucher->code);
    }

    /** Record a count an admin typed over on the Prizes page. */
    public function adjusted(Prize $prize, int $difference, ?User $staff, ?string $note = null): void
    {
        if ($difference !== 0) {
            $this->log($prize, StockMovement::TYPE_ADJUST, $difference, $staff, $note);
        }
    }

    /**
     * Counts for every prize in the campaign. `in_stock` is null when the prize
     * is unlimited.
     *
     * @return Collection<int, array{prize: Prize, in_stock: ?int, to_win: ?int, won: int, expired: int, redeemed: int}>
     */
    public function summary(Campaign $campaign): Collection
    {
        $prizes = $campaign->prizes()->orderBy('sort_order')->orderBy('id')->get();

        $count = fn (string $scope) => Voucher::query()
            ->whereIn('prize_id', $prizes->modelKeys())
            ->{$scope}()
            ->selectRaw('prize_id, COUNT(*) as total')
            ->groupBy('prize_id')
            ->pluck('total', 'prize_id');

        $active = $count('stillActive');
        $lapsed = $count('expiredUnused');
        $redeemed = $count('redeemed');

        return $prizes->map(function (Prize $prize) use ($active, $lapsed, $redeemed) {
            $toWin = $prize->tracksStock() ? max(0, $prize->inventory_quantity) : null;
            $won = (int) ($active[$prize->id] ?? 0);
            $expired = (int) ($lapsed[$prize->id] ?? 0);

            return [
                'prize' => $prize,
                'in_stock' => $toWin === null ? null : $toWin + $won + $expired,
                'to_win' => $toWin,
                'won' => $won,
                'expired' => $expired,
                'redeemed' => (int) ($redeemed[$prize->id] ?? 0),
            ];
        });
    }

    private function log(Prize $prize, string $type, int $quantity, ?User $staff, ?string $note = null, ?Voucher $voucher = null): void
    {
        StockMovement::create([
            'campaign_id' => $prize->campaign_id,
            'prize_id' => $prize->id,
            'item_name' => $prize->name,
            'type' => $type,
            'quantity' => $quantity,
            'voucher_id' => $voucher?->id,
            'user_id' => $staff?->id,
            'note' => filled($note) ? trim($note) : null,
        ]);
    }
}
