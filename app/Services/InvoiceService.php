<?php

namespace App\Services;

use App\Exceptions\SpinException;
use App\Models\Campaign;
use App\Models\FormField;
use App\Models\Player;
use App\Models\PlayerFormResponse;
use App\Models\SpinInvoice;
use App\Models\SpinSession;

/**
 * One spin per invoice. Switched on by adding an "invoice" field to the
 * campaign's registration form.
 *
 * The number a player types is only pending (it lives in their form response).
 * It is spent when a spin starts, so a mistyped number never locks out the
 * customer who really holds that invoice.
 */
class InvoiceService
{
    public const MESSAGE_USED = 'This invoice number has already been used for a spin.';

    /** Upper-case letters and digits only: "inv 00-12" becomes "INV0012". */
    public static function normalise(?string $number): string
    {
        return mb_strtoupper((string) preg_replace('/[^\pL\pN]+/u', '', (string) $number));
    }

    public function fieldFor(Campaign $campaign): ?FormField
    {
        return $campaign->formFields()
            ->where('field_type', FormField::TYPE_INVOICE)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->first();
    }

    public function isUsed(Campaign $campaign, ?string $number): bool
    {
        return SpinInvoice::where('campaign_id', $campaign->id)
            ->where('invoice_key', self::normalise($number))
            // A spin that expired or failed gave no prize, so it does not count.
            ->whereHas('spinSession', fn ($q) => $q->whereIn('status', [SpinSession::STATUS_ACTIVE, SpinSession::STATUS_COMPLETED]))
            ->exists();
    }

    /** The invoice the player has entered but not spun with yet, if any. */
    public function pendingFor(Player $player, Campaign $campaign, FormField $field): ?string
    {
        $responses = PlayerFormResponse::where('player_id', $player->id)
            ->where('campaign_id', $campaign->id)
            ->first()?->responses;
        $number = trim((string) data_get($responses, $field->field_key));

        return self::normalise($number) !== '' && ! $this->isUsed($campaign, $number) ? $number : null;
    }

    /**
     * Spend the player's pending invoice. Must run inside the transaction that
     * already holds the global spin lock; the unique index is the backstop.
     *
     * @throws SpinException
     */
    public function spend(Player $player, Campaign $campaign, SpinSession $session): void
    {
        if (! $field = $this->fieldFor($campaign)) {
            return;
        }

        $number = $this->pendingFor($player, $campaign, $field);
        if ($number === null) {
            throw SpinException::notEligible(self::MESSAGE_USED);
        }

        $key = self::normalise($number);

        // Replaces a row left behind by an expired or failed spin.
        SpinInvoice::updateOrCreate(
            ['campaign_id' => $campaign->id, 'invoice_key' => $key],
            ['player_id' => $player->id, 'spin_session_id' => $session->id, 'invoice_number' => $number]
        );
    }
}
