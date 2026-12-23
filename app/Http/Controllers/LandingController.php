<?php

namespace App\Http\Controllers;

use App\Models\Campaign;
use App\Services\WheelAnimationService;
use App\Support\Settings;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;

class LandingController extends Controller
{
    public function index(WheelAnimationService $animation): View
    {
        $campaign = Campaign::current();
        $player = Auth::guard('player')->user();

        $prizes = $campaign ? $campaign->activePrizes()->get() : collect();

        return view('landing', [
            'campaign' => $campaign,
            'prizes' => $prizes,
            // Only what the decorative hero wheel draws.
            'segments' => $campaign
                ? collect($animation->segments($campaign, $prizes))->map(fn (array $s) => Arr::only($s, ['label', 'color', 'image']))->all()
                : [],
            'player' => $player,
            'tagline' => Settings::get('branding.tagline'),
            'appName' => Settings::get('branding.app_name', config('app.name')),
        ]);
    }
}
