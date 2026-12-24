<?php

namespace Tests\Feature;

use App\Exceptions\SpinException;
use App\Livewire\Admin\Campaigns;
use App\Livewire\Admin\RedeemVoucher;
use App\Livewire\Player\RegistrationForm;
use App\Models\Campaign;
use App\Models\Player;
use App\Models\Prize;
use App\Models\SpinInvoice;
use App\Models\SpinSession;
use App\Models\User;
use App\Models\Voucher;
use App\Services\SpinEligibilityService;
use App\Services\SpinLockService;
use App\Services\SpinService;
use Database\Seeders\TechResetRoadshowSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\TestCase;

class TechResetRoadshowTest extends TestCase
{
    use RefreshDatabase;

    private Campaign $campaign;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-29 14:00:00');
        $this->seed(TechResetRoadshowSeeder::class);
        $this->campaign = Campaign::current();
        // Player pages are phone-only.
        $this->withHeader('User-Agent', 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_0 like Mac OS X) Mobile/15E148 Safari/604.1');
    }

    private function submitForm(Player $player, string $invoice)
    {
        $this->actingAs($player, 'player');

        return Livewire::test(RegistrationForm::class)
            ->set('responses.full_name', 'Aisyah')
            ->set('responses.phone', '0123456789')
            ->set('responses.invoice_number', $invoice)
            ->set('responses.hear_about_us', 'tiktok')
            ->set('responses.consent', true)
            ->call('submit');
    }

    private function spin(Player $player): SpinSession
    {
        $spins = app(SpinService::class);
        $session = $spins->complete($spins->start($player));
        app(SpinLockService::class)->release($session);

        return $session->fresh();
    }

    public function test_seeder_creates_the_event_as_briefed(): void
    {
        $this->assertSame('Tech Reset Roadshow', $this->campaign->name);
        $this->assertSame('2026-12-28 00:00:00', $this->campaign->starts_at->toDateTimeString());
        $this->assertSame('2027-01-03 23:59:59', $this->campaign->ends_at->toDateTimeString());
        $this->assertSame([
            'ZUS RM5 Voucher' => 50, 'Roadshow RM5 Voucher' => 50, 'Roadshow RM10 Voucher' => 50,
            'Roadshow RM15 Voucher' => 30, 'Roadshow RM20 Voucher' => 20, 'Roadshow RM50 Voucher' => 20,
            'Brightstar Keycap' => 50, 'White Shopping Bag' => 100,
        ], $this->campaign->activePrizes()->pluck('inventory_quantity', 'name')->all());
        $this->assertSame(5, $this->campaign->prizes()->where('type', Prize::TYPE_VOUCHER)->count());
        $this->assertSame(0, $this->campaign->prizes()->whereColumn('weight', '!=', 'inventory_quantity')->count());
    }

    public function test_running_the_seeder_again_never_resets_live_stock(): void
    {
        $this->campaign->prizes()->first()->update(['inventory_quantity' => 7]);
        $this->campaign->update(['active' => false]);

        $this->seed(TechResetRoadshowSeeder::class);

        $this->assertSame(1, Campaign::count());
        $this->assertSame(8, Prize::count());
        $this->assertSame(7, $this->campaign->prizes()->first()->inventory_quantity);
        $this->assertFalse($this->campaign->fresh()->active);
    }

    public function test_seeder_switches_off_other_campaigns_but_keeps_their_data(): void
    {
        $this->campaign->delete();
        $old = Campaign::factory()->create();
        Prize::factory()->for($old)->create();

        $this->seed(TechResetRoadshowSeeder::class);

        $this->assertFalse($old->fresh()->active);
        $this->assertSame(1, $old->prizes()->count());
        $this->assertSame('Tech Reset Roadshow', Campaign::current()->name);
    }

    public function test_spinning_only_works_during_the_event(): void
    {
        $player = Player::factory()->create();
        $this->submitForm($player, 'INV-1001')->assertHasNoErrors();
        $check = fn (string $at) => tap(null, fn () => Carbon::setTestNow($at)) ?? app(SpinEligibilityService::class)->check($player->fresh(), $this->campaign);

        $before = $check('2026-12-27 23:59:59');
        $this->assertFalse($before['eligible']);
        $this->assertStringContainsString('28 Dec 2026', $before['message']);
        $this->assertTrue($check('2026-12-28 00:00:00')['eligible']);
        $this->assertTrue($check('2027-01-03 23:59:59')['eligible']);
        $this->assertFalse($check('2027-01-04 00:00:00')['eligible']);
    }

    public function test_each_invoice_gives_one_spin_and_a_new_invoice_gives_another(): void
    {
        $player = Player::factory()->create();
        $this->submitForm($player, 'INV-1001')->assertHasNoErrors();
        $this->spin($player);

        $this->assertSame('invoice_required', app(SpinEligibilityService::class)->check($player->fresh(), $this->campaign)['reason']);
        try {
            app(SpinService::class)->start($player->fresh());
            $this->fail('A spent invoice must not spin again');
        } catch (SpinException) {
            $this->assertSame(1, SpinSession::count());
        }

        // The form asks for a fresh number and keeps the other answers.
        Livewire::test(RegistrationForm::class)
            ->assertSet('responses.invoice_number', '')
            ->assertSet('responses.full_name', 'Aisyah');

        $this->submitForm($player, 'INV-1002')->assertHasNoErrors();
        $this->spin($player->fresh());
        $this->assertSame(2, SpinInvoice::count());
    }

    public function test_a_used_invoice_is_rejected_for_everyone_however_it_is_typed(): void
    {
        $this->submitForm($first = Player::factory()->create(), 'INV-1001');
        $this->spin($first);

        $second = Player::factory()->create();
        $this->submitForm($second, ' inv 1001 ')->assertHasErrors('responses.invoice_number');
        $this->submitForm($second, '--')->assertHasErrors('responses.invoice_number');
        $this->submitForm($second, '')->assertHasErrors('responses.invoice_number');
    }

    public function test_only_the_first_to_spin_gets_an_invoice_two_players_entered(): void
    {
        $this->submitForm($a = Player::factory()->create(), 'INV-1001')->assertHasNoErrors();
        $this->submitForm($b = Player::factory()->create(), 'INV-1001')->assertHasNoErrors();
        $this->spin($a);

        $this->expectException(SpinException::class);
        app(SpinService::class)->start($b->fresh());
    }

    public function test_an_expired_spin_gives_the_invoice_back(): void
    {
        $player = Player::factory()->create();
        $this->submitForm($player, 'INV-1001');
        $session = app(SpinService::class)->start($player);
        app(SpinLockService::class)->release($session, SpinSession::STATUS_EXPIRED);

        $this->spin($player->fresh());

        $this->assertSame(1, SpinInvoice::count());
        $this->assertNotSame($session->id, SpinInvoice::first()->spin_session_id);
    }

    public function test_vouchers_expire_with_the_event_and_staff_see_the_invoice(): void
    {
        $this->campaign->prizes()->where('name', '!=', 'Roadshow RM50 Voucher')->update(['is_active' => false]);
        $player = Player::factory()->create();
        $this->submitForm($player, 'INV-1001');
        $session = $this->spin($player);

        $voucher = Voucher::sole();
        $this->assertSame('2027-01-03 23:59:59', $voucher->expires_at->toDateTimeString());
        $this->get(route('spin.result', $session))->assertOk()->assertSee('INV-1001')->assertSee('Minimum spend RM600.');

        $this->actingAs(User::factory()->create(['is_staff' => true]), 'web');
        Livewire::test(RedeemVoucher::class)
            ->set('codeInput', $voucher->code)->call('lookup')
            ->assertSee('INV-1001')
            ->assertSet('pending.staff_redemption_reminder', "Check the customer's invoice is RM300 or above. Minimum spend RM600.");
        $this->get(route('admin.spins', ['search' => 'INV-1001']))->assertOk()->assertSee($player->email);
    }

    public function test_physical_prizes_show_the_invoice_and_a_code_until_the_event_ends(): void
    {
        $this->campaign->prizes()->where('name', '!=', 'White Shopping Bag')->update(['is_active' => false]);
        $player = Player::factory()->create();
        $this->submitForm($player, 'INV-1001');
        $session = $this->spin($player);

        $voucher = Voucher::sole();
        $this->assertSame('2027-01-03 23:59:59', $voucher->expires_at->toDateTimeString());
        $this->assertSame("Check the customer's invoice is RM300 or above.", $voucher->staff_redemption_reminder);
        $this->get(route('spin.result', $session))
            ->assertSee('White Shopping Bag')->assertSee('INV-1001')->assertSee($voucher->code);
        $this->get(route('spin'))->assertOk()->assertSee('Enter invoice number');
    }

    public function test_editing_the_campaign_keeps_the_voucher_expiry_setting(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]), 'web');

        Livewire::test(Campaigns::class)->call('edit', $this->campaign->id)
            ->assertSet('vouchers_expire_at_end', true)
            ->set('name', 'Tech Reset')->call('save')->assertHasNoErrors();

        $this->assertTrue($this->campaign->fresh()->vouchersExpireAtEnd());
    }
}
