<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Domain error raised when a voucher lookup or redemption cannot proceed.
 */
class VoucherException extends RuntimeException
{
    public function __construct(
        public readonly string $reason,
        string $message,
    ) {
        parent::__construct($message);
    }

    public static function notFound(string $message = 'No prize was found for that code.'): self
    {
        return new self('not_found', $message);
    }

    public static function alreadyRedeemed(string $message = 'This prize has already been claimed.'): self
    {
        return new self('already_redeemed', $message);
    }

    public static function expired(string $message = 'This code has expired.'): self
    {
        return new self('expired', $message);
    }

    public static function notRedeemable(string $message = 'This code cannot be used.'): self
    {
        return new self('not_redeemable', $message);
    }

    public static function itemScanRequired(): self
    {
        return new self('item_scan_required', 'Scan the item before handing it over.');
    }

    public static function wrongItem(string $expected, ?string $scanned): self
    {
        return new self('wrong_item', $scanned
            ? "Wrong item. This customer won {$expected}, but you scanned {$scanned}."
            : "That barcode does not match. This customer won {$expected}.");
    }
}
