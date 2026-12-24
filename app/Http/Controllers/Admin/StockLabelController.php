<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Campaign;
use App\Models\Prize;
use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Writer\SvgWriter;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Picqer\Barcode\BarcodeGeneratorSVG;

/**
 * Printable item labels: one per physical prize, or an A4 sheet of the same
 * label for ?prize=ID. Each carries its code as a QR code and a barcode.
 */
class StockLabelController extends Controller
{
    private const PER_SHEET = 24;

    public function __invoke(Request $request): View
    {
        $id = $request->integer('prize');

        $prizes = Campaign::current()?->prizes()
            ->where('type', Prize::TYPE_PHYSICAL)
            ->when($id, fn ($query) => $query->whereKey($id))
            ->orderBy('sort_order')
            ->get() ?? collect();

        abort_if($prizes->isEmpty(), 404);

        return view('admin.stock-labels', [
            'copies' => $id ? self::PER_SHEET : 1,
            'labels' => $prizes->map(fn (Prize $prize) => [
                'name' => $prize->name,
                'code' => $prize->itemCode(),
                'qr' => (new Builder(writer: new SvgWriter))->build(data: $prize->itemCode(), size: 200, margin: 0)->getDataUri(),
                'barcode' => 'data:image/svg+xml;base64,'.base64_encode(
                    (new BarcodeGeneratorSVG)->getBarcode($prize->itemCode(), BarcodeGeneratorSVG::TYPE_CODE_128, 2, 50)
                ),
            ]),
        ]);
    }
}
