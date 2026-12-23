<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SpinSession;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SpinExportController extends Controller
{
    public function export(Request $request): StreamedResponse
    {
        $query = SpinSession::query()
            ->with(['player:id,email,display_name', 'prize:id,name,rarity', 'campaign:id,name', 'invoice'])
            ->when($request->filled('search'), fn ($q) => $q->matching((string) $request->string('search')))
            ->when($request->filled('campaign_id'), fn ($q) => $q->where('campaign_id', $request->integer('campaign_id')))
            ->when($request->filled('prize_id'), fn ($q) => $q->where('prize_id', $request->integer('prize_id')))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->latest();

        $filename = 'spins-'.now()->format('Y-m-d-His').'.csv';

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['ID', 'Campaign', 'Email', 'Display name', 'Invoice', 'Prize', 'Rarity', 'Status', 'Started at', 'Completed at']);

            $query->chunk(500, function ($sessions) use ($out) {
                foreach ($sessions as $s) {
                    fputcsv($out, [
                        $s->id,
                        $s->campaign?->name,
                        $s->player?->email,
                        $s->player?->display_name,
                        $s->invoice?->invoice_number,
                        $s->prize?->name,
                        $s->prize?->rarity,
                        $s->status,
                        $s->started_at?->toDateTimeString(),
                        $s->completed_at?->toDateTimeString(),
                    ]);
                }
            });

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }
}
