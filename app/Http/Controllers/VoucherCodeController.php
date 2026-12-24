<?php

namespace App\Http\Controllers;

use App\Models\Voucher;
use App\Services\VoucherService;
use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Writer\SvgWriter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Picqer\Barcode\BarcodeGeneratorSVG;

/**
 * What a winner's phone loads for their code: the ticket itself, and its QR
 * code and Code128 barcode (both encode the same value). Rendered on the fly,
 * and the images only while the code can still be redeemed.
 */
class VoucherCodeController extends Controller
{
    public function __construct(protected VoucherService $vouchers) {}

    /** Polled by resources/js/prize-ticket.js; sends HTML only on a change. */
    public function ticket(Request $request, string $code): JsonResponse
    {
        $voucher = $this->vouchers->findByCode($code);
        abort_if(! $voucher, 404);

        $status = $voucher->publicStatus();

        return response()->json([
            'status' => $status,
            'html' => $request->query('status') === $status
                ? null
                : view('components.voucher-ticket-body', ['voucher' => $voucher])->render(),
        ])->header('Cache-Control', 'no-store');
    }

    public function qr(string $code): Response
    {
        $result = (new Builder(writer: new SvgWriter()))->build(
            data: $this->usable($code)->code,
            size: 320,
            margin: 12,
        );

        return $this->image($result->getString());
    }

    public function barcode(string $code): Response
    {
        $generator = new BarcodeGeneratorSVG();

        return $this->image($generator->getBarcode($this->usable($code)->code, $generator::TYPE_CODE_128, 2.4, 70));
    }

    private function usable(string $code): Voucher
    {
        $voucher = $this->vouchers->findByCode($code);
        abort_if(! $voucher, 404);
        abort_unless($voucher->isRedeemable(), 410);

        return $voucher;
    }

    private function image(string $svg): Response
    {
        return response($svg, 200, ['Content-Type' => 'image/svg+xml', 'Cache-Control' => 'no-store']);
    }
}
