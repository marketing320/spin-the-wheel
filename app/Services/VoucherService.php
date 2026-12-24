<?php

namespace App\Services;

use App\Exceptions\VoucherException;
use App\Models\Campaign;
use App\Models\FormField;
use App\Models\Player;
use App\Models\Prize;
use App\Models\SpinResult;
use App\Models\User;
use App\Models\Voucher;
use App\Support\ItemCode;
use App\Support\PrivacyMask;
use App\Support\Settings;
use Illuminate\Support\Facades\DB;

/**
 * Generates and redeems the one-time code behind every win. Voucher prizes are
 * redeemed by the code alone; physical prizes also need the item scanned.
 * Redemption always happens on the staff side
 * (App\Livewire\Admin\RedeemVoucher) after the player has been shown their
 * code/QR/barcode.
 */
class VoucherService
{
    public function __construct(protected StockService $stock) {}

    /**
     * Create the code for a completed spin result. Idempotent — safe to call
     * more than once for the same result.
     */
    public function generateForResult(SpinResult $result): ?Voucher
    {
        $prize = $result->prize;

        if (! $prize) {
            return null;
        }

        $existing = Voucher::where('spin_result_id', $result->id)->first();
        if ($existing) {
            return $existing;
        }

        $campaign = $result->campaign;
        $hours = (int) ($prize->voucher_expiry_hours ?: Settings::get('redemption.voucher_expiry_hours', 24));

        return Voucher::create([
            'spin_result_id' => $result->id,
            'campaign_id' => $result->campaign_id,
            'player_id' => $result->player_id,
            'prize_id' => $prize->id,
            'code' => $this->generateUniqueCode(),
            'staff_redemption_reminder' => $prize->staff_redemption_reminder,
            'status' => Voucher::STATUS_PENDING,
            // Physical prizes can be collected until the event is over.
            'expires_at' => $campaign?->ends_at && (! $prize->isVoucher() || $campaign->vouchersExpireAtEnd())
                ? $campaign->ends_at
                : now()->addHours(max(1, $hours)),
        ]);
    }

    public function findByCode(string $code): ?Voucher
    {
        $code = mb_strtoupper(trim($code));

        return Voucher::with(['prize', 'player', 'campaign', 'redeemedByUser'])
            ->where('code', $code)
            ->first();
    }

    /**
     * Redeem a voucher on behalf of a staff member. Locks the row so two
     * cashiers can't redeem the same code at once.
     *
     * @param  string|null  $itemCode  barcode scanned on a physical item. Scanning
     *                                 is optional, but what is scanned must match.
     *
     * @throws VoucherException when the voucher is not currently redeemable.
     */
    public function redeem(Voucher $voucher, User $staff, ?string $itemCode = null): Voucher
    {
        return DB::transaction(function () use ($voucher, $staff, $itemCode) {
            $locked = Voucher::whereKey($voucher->id)->lockForUpdate()->first();

            if (! $locked || ! $locked->isRedeemable()) {
                $this->throwForUnredeemable($locked ?? $voucher);
            }

            $prize = $locked->prize;

            if (! $prize->isVoucher()) {
                if ($itemCode !== null) {
                    $this->checkItem($prize, $itemCode);
                }
                $this->stock->handOut($locked, $prize, $staff, $itemCode === null ? 'Item not scanned' : 'Item scanned');
            }

            $locked->forceFill([
                'status' => Voucher::STATUS_REDEEMED,
                'redeemed_at' => now(),
                'redeemed_by' => $staff->id,
            ])->save();

            return $locked;
        });
    }

    /**
     * Reverse a redemption made by mistake: the winner's code works again and a
     * physical item goes back into stock. Returns false if there is nothing to
     * undo, so two admins pressing at once only do it once.
     */
    public function undoRedemption(Voucher $voucher, User $admin): bool
    {
        return DB::transaction(function () use ($voucher, $admin) {
            $locked = Voucher::whereKey($voucher->id)->lockForUpdate()->first();

            if (! $locked?->isRedeemed()) {
                return false;
            }

            if (! $locked->prize->isVoucher()) {
                $this->stock->undoHandOut($locked, $locked->prize, $admin);
            }

            $locked->forceFill([
                'status' => Voucher::STATUS_PENDING,
                'undo_log' => [...($locked->undo_log ?? []), [
                    'undone_at' => now()->toDateTimeString(),
                    'undone_by' => $admin->name,
                    'redeemed_at' => $locked->redeemed_at?->toDateTimeString(),
                    'redeemed_by' => $locked->redeemedByUser?->name,
                ]],
                'redeemed_at' => null,
                'redeemed_by' => null,
            ])->save();

            return true;
        });
    }

    /**
     * @throws VoucherException unless the scanned barcode is this prize's own.
     */
    protected function checkItem(Prize $prize, string $itemCode): void
    {
        $scanned = ItemCode::normalize($itemCode);

        if ($scanned !== $prize->itemCode()) {
            throw VoucherException::wrongItem($prize->name, $this->findItem($scanned, $prize->campaign_id)?->name);
        }
    }

    /** The physical prize a barcode belongs to, so staff get a useful message. */
    public function findItem(string $code, ?int $campaignId): ?Prize
    {
        $code = ItemCode::normalize($code);

        return Prize::query()
            ->where('campaign_id', $campaignId)
            ->where('type', Prize::TYPE_PHYSICAL)
            ->get()
            ->first(fn (Prize $prize) => $prize->itemCode() === $code);
    }

    /**
     * @throws VoucherException always.
     */
    protected function throwForUnredeemable(Voucher $voucher): never
    {
        if ($voucher->isRedeemed()) {
            throw VoucherException::alreadyRedeemed();
        }

        if ($voucher->isExpired()) {
            throw VoucherException::expired();
        }

        throw VoucherException::notRedeemable();
    }

    /**
     * Privacy-masked customer details for the staff redemption screen: email
     * and full name are always available; phone only appears if the
     * campaign's registration form has a field typed "phone".
     *
     * @return array{email: ?string, full_name: ?string, phone: ?string}
     */
    public function maskedCustomerInfo(Player $player, Campaign $campaign): array
    {
        return [
            'email' => PrivacyMask::reveal3($player->email),
            'full_name' => PrivacyMask::reveal3($player->display_name),
            'phone' => PrivacyMask::reveal3($this->findPhone($player, $campaign)),
        ];
    }

    protected function findPhone(Player $player, Campaign $campaign): ?string
    {
        $phoneField = FormField::where('campaign_id', $campaign->id)
            ->where('field_type', 'phone')
            ->first();

        if (! $phoneField) {
            return null;
        }

        $response = $player->formResponses()
            ->where('campaign_id', $campaign->id)
            ->latest()
            ->first();

        $value = data_get($response?->responses, $phoneField->field_key);

        return is_string($value) ? $value : null;
    }

    protected function generateUniqueCode(): string
    {
        // Excludes visually ambiguous characters (0/O, 1/I/L).
        $alphabet = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

        do {
            $code = '';
            for ($i = 0; $i < 10; $i++) {
                $code .= $alphabet[random_int(0, mb_strlen($alphabet) - 1)];
            }
        } while (Voucher::where('code', $code)->exists());

        return $code;
    }
}
