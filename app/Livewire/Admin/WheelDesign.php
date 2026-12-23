<?php

namespace App\Livewire\Admin;

use App\Models\Campaign;
use App\Services\WheelAnimationService;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Read-only preview of the wheel exactly as players see it. Everything on the
 * wheel (names, colours, slots) comes from the campaign's prizes.
 */
#[Layout('components.layouts.admin', ['title' => 'Wheel Preview'])]
class WheelDesign extends Component
{
    public function render(WheelAnimationService $animation)
    {
        $campaign = Campaign::current();
        $segments = collect($campaign ? $animation->segments($campaign) : []);

        return view('livewire.admin.wheel-design', [
            'campaign' => $campaign,
            'segments' => $segments,
            'prizeSlots' => $segments->groupBy('prize_id'),
            'durationSeconds' => $campaign ? $animation->durationMs($campaign) / 1000 : null,
        ]);
    }
}
