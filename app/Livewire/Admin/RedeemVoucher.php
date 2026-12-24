<?php

namespace App\Livewire\Admin;

use App\Exceptions\VoucherException;
use App\Models\Campaign;
use App\Models\Voucher;
use App\Services\VoucherService;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Staff-facing redemption, the same for every prize: scan (camera or hardware
 * barcode scanner) or type the winner's code, check the prize + privacy-masked
 * customer details in the popup, press Hand over. For a physical prize, scanning the item
 * finishes it too, and refuses the wrong item.
 */
#[Layout('components.layouts.admin', ['title' => 'Redeem Prize'])]
class RedeemVoucher extends Component
{
    public string $codeInput = '';

    public ?string $error = null;

    /** The last completed claim, shown until the next scan. */
    public ?string $success = null;

    /** @var array<string, mixed>|null  the prize in the popup */
    #[Locked]
    public ?array $pending = null;

    /** @var array{key: string, prize: string, image: string}|null  the "Redeemed!" popup */
    #[Locked]
    public ?array $done = null;

    /** One entry point for every scan: the customer's code, then the item. */
    public function scan(VoucherService $vouchers, bool $fromCamera = false): void
    {
        // Scanning the item must not clear an "already claimed" warning.
        if ($this->pending && ! $this->pending['redeemable']
            && $vouchers->findItem($this->codeInput, Voucher::find($this->pending['voucher_id'])?->campaign_id)) {
            $this->codeInput = '';

            return;
        }

        if (! $this->canScanItem()) {
            $this->lookup($vouchers);

            return;
        }

        $code = trim($this->codeInput);
        $this->codeInput = '';

        if ($code === '') {
            $this->error = 'Scan or type the barcode on the item, or press Hand over.';

            return;
        }

        if (mb_strtoupper($code) === $this->pending['code']) {
            // The camera often still has the customer's code in view.
            if (! $fromCamera) {
                $this->error = "That is the customer's code again. Scan the barcode on the item, or press Hand over.";
            }

            return;
        }

        $this->complete($vouchers, $code);
    }

    public function lookup(VoucherService $vouchers): void
    {
        $this->error = null;
        $this->success = null;
        $this->done = null;
        $this->pending = null;

        $code = trim($this->codeInput);
        $this->codeInput = '';

        if ($code === '') {
            return;
        }

        $voucher = $vouchers->findByCode($code);

        if (! $voucher) {
            $item = $vouchers->findItem($code, Campaign::current()?->id);
            $this->error = $item
                ? "That is the barcode on the {$item->name}. Scan the customer's QR code first."
                : 'No prize was found for that code.';

            return;
        }

        $masked = $vouchers->maskedCustomerInfo($voucher->player, $voucher->campaign);
        $reminder = filled($voucher->staff_redemption_reminder)
            ? trim($voucher->staff_redemption_reminder)
            : null;

        $this->pending = [
            'voucher_id' => $voucher->id,
            'code' => $voucher->code,
            'prize_name' => $voucher->prize?->name,
            'prize_image' => $voucher->prize?->pictureUrl(),
            'physical' => ! $voucher->prize?->isVoucher(),
            'masked_email' => $masked['email'],
            'masked_full_name' => $masked['full_name'],
            'masked_phone' => $masked['phone'],
            'invoice_number' => $voucher->spinResult?->spinSession?->invoice?->invoice_number,
            'expires_at_human' => $voucher->expires_at->format('M j, Y g:i A'),
            'redeemable' => $voucher->isRedeemable(),
            'status' => $voucher->isRedeemed() ? 'redeemed' : ($voucher->isExpired() ? 'expired' : 'pending'),
            'claimed_at' => $voucher->redeemed_at?->format('M j, Y g:i A'),
            'claimed_by' => $voucher->redeemedByUser?->name,
            'staff_redemption_reminder' => $reminder,
        ];

        $this->syncScanner();
    }

    /** @param  int  $voucherId  the prize on screen when staff pressed the button */
    public function handOver(VoucherService $vouchers, int $voucherId): void
    {
        if (($this->pending['voucher_id'] ?? null) === $voucherId) {
            $this->complete($vouchers);
        }
    }

    public function cancel(): void
    {
        $this->pending = null;
        $this->error = null;
        $this->success = null;
        $this->done = null;
        $this->codeInput = '';
        $this->syncScanner();
    }

    public function canScanItem(): bool
    {
        return $this->pending !== null && $this->pending['physical'] && $this->pending['redeemable'];
    }

    private function complete(VoucherService $vouchers, ?string $itemCode = null): void
    {
        $staff = Auth::guard('web')->user();
        abort_unless((bool) $staff?->canAccessStaffTools(), 403);

        $this->error = null;

        try {
            $voucher = Voucher::find($this->pending['voucher_id']) ?? throw VoucherException::notFound();
            $vouchers->redeem($voucher, $staff, $itemCode);
        } catch (VoucherException $e) {
            // Redeemed at another counter or expired since it was scanned: show
            // that popup instead. After a wrong item, the right one can follow.
            if ($e->reason !== 'wrong_item') {
                $this->codeInput = $this->pending['code'];
                $this->lookup($vouchers);

                return;
            }
            $this->error = $e->getMessage();

            return;
        }

        $prize = $this->pending;
        $this->cancel();
        $this->success = "Redeemed: {$prize['prize_name']}. Code {$prize['code']} can't be used again.";
        $this->done = [
            'key' => $prize['code'].now()->getTimestampMs(),
            'prize' => $prize['prize_name'],
            'image' => $prize['prize_image'],
        ];
    }

    /** Tells the camera and the scan box whether a scan is expected. */
    private function syncScanner(): void
    {
        $this->dispatch('claim-scanner', on: $this->pending === null || $this->canScanItem());
    }

    public function render()
    {
        return view('livewire.admin.redeem-voucher', ['canScanItem' => $this->canScanItem()]);
    }
}
