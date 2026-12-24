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
 * Staff-facing claims: scan (camera or hardware barcode scanner) or type the
 * winner's code and review the prize + privacy-masked customer details. A
 * voucher is then confirmed with a button; a physical prize by scanning the
 * item itself. Two-step by design so a bad scan can't burn a code.
 */
#[Layout('components.layouts.admin', ['title' => 'Claim Prize'])]
class RedeemVoucher extends Component
{
    public string $codeInput = '';

    public ?string $error = null;

    /** The last completed claim, shown until the next scan. */
    public ?string $success = null;

    /** @var array<string, mixed>|null */
    #[Locked]
    public ?array $pending = null;

    /** One entry point for every scan: the customer's code, then the item. */
    public function scan(VoucherService $vouchers): void
    {
        // Scanning the item must not clear an "already claimed" warning.
        if ($this->pending && ! $this->pending['redeemable']
            && $vouchers->findItem($this->codeInput, Voucher::find($this->pending['voucher_id'])?->campaign_id)) {
            $this->codeInput = '';

            return;
        }

        if (! $this->needsItem()) {
            $this->lookup($vouchers);

            return;
        }

        $code = trim($this->codeInput);
        $this->codeInput = '';

        // The customer's QR code is often still in front of the camera.
        if ($code === '' || mb_strtoupper($code) === $this->pending['code']) {
            return;
        }

        $this->complete($vouchers, $code);
    }

    public function lookup(VoucherService $vouchers): void
    {
        $this->error = null;
        $this->success = null;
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
            'expires_at' => $voucher->expires_at->toIso8601String(),
            'expires_at_human' => $voucher->expires_at->format('M j, Y g:i A'),
            'redeemable' => $voucher->isRedeemable(),
            'status' => $voucher->isRedeemed() ? 'redeemed' : ($voucher->isExpired() ? 'expired' : 'pending'),
            'claimed_at' => $voucher->redeemed_at?->format('M j, Y g:i A'),
            'claimed_by' => $voucher->redeemedByUser?->name,
            'staff_redemption_reminder' => $reminder,
        ];

        $this->syncScanner();

        // A popup would swallow the item scan that comes next, so physical
        // prizes show it on the page. It must never cover a refusal.
        if ($reminder && $this->pending['redeemable'] && ! $this->needsItem()) {
            $this->dispatch(
                'voucher-reminder',
                title: 'Staff redemption reminder',
                message: $reminder,
            );
        }
    }

    public function confirmRedeem(VoucherService $vouchers): void
    {
        if ($this->pending) {
            $this->complete($vouchers);
        }
    }

    public function cancel(): void
    {
        $this->pending = null;
        $this->error = null;
        $this->success = null;
        $this->codeInput = '';
        $this->syncScanner();
    }

    public function needsItem(): bool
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
            // A wrong or missing item can be scanned again.
            if (! in_array($e->reason, ['wrong_item', 'item_scan_required'], true)) {
                $this->cancel();
            }
            $this->error = $e->getMessage();

            return;
        }

        $done = $this->pending['physical'] ? 'handed over' : 'redeemed';
        $message = "{$this->pending['prize_name']} {$done}. Code {$voucher->code} can't be used again.";
        $this->cancel();
        $this->success = $message;
    }

    /** Tells the camera and the scan box whether a scan is expected. */
    private function syncScanner(): void
    {
        $this->dispatch('claim-scanner', on: $this->pending === null || $this->needsItem());
    }

    public function render()
    {
        return view('livewire.admin.redeem-voucher', ['needsItem' => $this->needsItem()]);
    }
}
