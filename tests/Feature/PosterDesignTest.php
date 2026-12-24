<?php

namespace Tests\Feature;

use App\Livewire\Admin\Prizes;
use App\Models\Campaign;
use App\Models\Prize;
use App\Models\User;
use App\Services\WheelAnimationService;
use App\Support\PrizeArt;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PosterDesignTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<int, array<string, mixed>> */
    private function segments(int $prizes): array
    {
        $campaign = Campaign::factory()->create();
        Prize::factory()->count($prizes)->for($campaign)->create();

        return app(WheelAnimationService::class)->segments($campaign);
    }

    public function test_slices_alternate_navy_and_red_with_no_two_neighbours_alike(): void
    {
        foreach ([2, 5, 8, 9] as $count) {
            $colors = array_column($this->segments($count), 'color');

            foreach ($colors as $i => $color) {
                $this->assertNotSame($color, $colors[($i + 1) % $count], "Slices {$i} and next of {$count}");
            }
        }

        $this->assertSame(WheelAnimationService::SLICE_COLORS, array_values(array_unique(array_column($this->segments(8), 'color'))));
    }

    public function test_a_colour_chosen_by_an_admin_wins_over_the_automatic_one(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $campaign = Campaign::factory()->create();
        $prize = Prize::factory()->for($campaign)->create(['weight' => 10]);

        Livewire::test(Prizes::class)->call('edit', $prize->id)
            ->assertSet('custom_color', false)
            ->set('custom_color', true)->set('color', 'red')->call('save')->assertHasErrors('color')
            ->set('color', '#112233')->call('save')->assertHasNoErrors();
        $this->assertSame('#112233', app(WheelAnimationService::class)->segments($campaign)[0]['color']);

        // Unticking returns to automatic, even with a half-typed colour left behind.
        Livewire::test(Prizes::class)->call('edit', $prize->id)
            ->assertSet('custom_color', true)
            ->set('color', '#1')->set('custom_color', false)->call('save')->assertHasNoErrors();
        $this->assertNull($prize->fresh()->color);
    }

    public function test_prizes_without_an_upload_get_a_picture_that_suits_their_name(): void
    {
        $url = fn (string $name) => PrizeArt::url(new Prize(['name' => $name]));

        $this->assertStringEndsWith('/prize-art/voucher/20', $url('Roadshow RM20 Voucher'));
        $this->assertStringEndsWith('/prize-art/coffee/5', $url('ZUS RM5 Voucher'));
        $this->assertStringEndsWith('/img/prizes/keycaps.svg', $url('Brightstar Keycap'));
        $this->assertStringEndsWith('/img/prizes/bag.svg', $url('White Shopping Bag'));
        $this->assertStringEndsWith('/img/prizes/gift.svg', $url('Grand Prize'));

        $uploaded = new Prize(['name' => 'RM20 Voucher', 'image_path' => 'prizes/own.png']);
        $this->assertStringEndsWith('prizes/own.png', $uploaded->pictureUrl());
    }

    public function test_voucher_pictures_are_valid_svg_and_set_no_cookies(): void
    {
        foreach (['voucher', 'coffee'] as $style) {
            $response = $this->get("/prize-art/{$style}/1250")->assertOk()->assertHeader('Content-Type', 'image/svg+xml');
            $this->assertNotFalse(simplexml_load_string($response->getContent()));
            $this->assertEmpty($response->headers->getCookies());
        }

        $this->get('/prize-art/other/5')->assertNotFound();
        $this->get('/prize-art/voucher/12345')->assertNotFound();
    }

    public function test_only_the_home_page_and_event_screens_animate(): void
    {
        Prize::factory()->for(Campaign::factory()->create())->create();

        $home = $this->withHeader('User-Agent', 'iPhone Mobile')->get('/')->assertOk()->getContent();
        $this->assertStringContainsString('fireworks fireworks-live', $home);
        $this->assertStringContainsString('wheel-face animate-wheel-idle', $home);

        $this->get('/live-view')->assertSee('fireworks fireworks-live', false);
        $this->get('/register')->assertSee('class="fireworks"', false)->assertDontSee('fireworks-live', false);
    }

    public function test_the_migration_clears_only_the_roadshow_colours(): void
    {
        $roadshow = Prize::factory()->for(Campaign::factory()->create(['slug' => 'tech-reset-roadshow-2026']))->create(['color' => '#24b26b']);
        $other = Prize::factory()->for(Campaign::factory()->create())->create(['color' => '#24b26b']);

        (require database_path('migrations/2026_12_23_000002_use_poster_colours_for_tech_reset_roadshow.php'))->up();

        $this->assertNull($roadshow->fresh()->color);
        $this->assertSame('#24b26b', $other->fresh()->color);
    }
}
