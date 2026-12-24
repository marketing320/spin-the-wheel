<?php

namespace App\Support;

/** Barcodes on physical items, in one form however they were scanned or typed. */
class ItemCode
{
    /** Codes the app gives items that have no barcode of their own. */
    public const PREFIX = 'ITEM-';

    public static function normalize(?string $code): string
    {
        $code = mb_strtoupper((string) preg_replace('/\s+/', '', (string) $code));

        // The same UPC barcode reads as 12 digits on some scanners and as 13
        // with a leading zero on others.
        return preg_match('/^0\d{12}$/', $code) ? substr($code, 1) : $code;
    }
}
