<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Campaign;
use App\Models\StockMovement;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** CSV of every stock movement in the active campaign. Admin only. */
class StockExportController extends Controller
{
    public function __invoke(): StreamedResponse
    {
        $query = StockMovement::query()
            ->where('campaign_id', Campaign::current()?->id)
            ->with(['user:id,name', 'voucher:id,code,player_id', 'voucher.player:id,email,display_name'])
            ->orderBy('id');

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Time', 'Prize', 'Change', 'Type', 'Staff', 'Prize code', 'Customer email', 'Customer name', 'Note']);

            $query->chunk(500, function ($movements) use ($out) {
                foreach ($movements as $m) {
                    fputcsv($out, array_map($this->plainText(...), [
                        $m->created_at?->toDateTimeString(),
                        $m->item_name,
                        $m->quantity,
                        $m->typeLabel(),
                        $m->user?->name,
                        $m->voucher?->code,
                        $m->voucher?->player?->email,
                        $m->voucher?->player?->display_name,
                        $m->note,
                    ]));
                }
            });

            fclose($out);
        }, 'stock-'.now()->format('Y-m-d-His').'.csv', ['Content-Type' => 'text/csv']);
    }

    /** Typed text starting with = + - @ would run as a formula in Excel. */
    private function plainText(mixed $value): mixed
    {
        return is_string($value) && preg_match('/^[=+\-@\t\r]/', $value) ? "'{$value}" : $value;
    }
}
