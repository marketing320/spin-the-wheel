<?php

namespace App\Http\Controllers;

use App\Support\PrizeArt;
use Illuminate\Http\Response;

/** Serves the drawn voucher picture for prizes without an uploaded image. */
class PrizeArtController extends Controller
{
    public function voucher(string $style, int $amount): Response
    {
        return response(PrizeArt::voucher($style, $amount), 200, [
            'Content-Type' => 'image/svg+xml',
            'Cache-Control' => 'public, max-age=604800',
        ]);
    }
}
