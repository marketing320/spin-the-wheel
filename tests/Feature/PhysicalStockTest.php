<?php

namespace Tests\Feature;

use App\Events\SpinCompleted;
use App\Livewire\Admin\Prizes;
use App\Livewire\Admin\RedeemVoucher;
use App\Livewire\Admin\Stock;
use App\Models\Campaign;
use App\Models\Player;
use App\Models\Prize;
use App\Models\SpinSession;
use App\Models\StockMovement;
use App\Models\User;
use App\Models\Voucher;
use App\Services\CampaignResetService;
use App\Services\SpinLockService;
use App\Services\SpinService;
use App\Services\StockService;
use App\Services\VoucherRotationService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Livewire\Livewire;
use Tests\TestCase;

class PhysicalStockTest extends TestCase
{
    use RefreshDatabase;

    private Campaign $campaign;

    private Prize $keycap;

    private User $staff;

    protected function setUp(): void
    {
        parent::setUp();
        $this->campaign = Campaign::factory()->create(['ends_at' => now()->addDays(5)]);
        $this->keycap = $this->item('Keycap', 10);
        $this->staff = User::factory()->create(['is_staff' => true, 'name' => 'Aina']);
        $this->actingAs($this->staff, 'web');
    }

    private function item(string $name, int $stock, array $extra = []): Prize
    {
        return Prize::factory()->for($this->campaign)->create([
            'name' => $name, 'type' => Prize::TYPE_PHYSICAL, 'inventory_enabled' => true, 'inventory_quantity' => $stock, ...$extra,
        ]);
    }

    /** Spin until done with only the given prize on the wheel. */
    private function win(Prize $prize): Voucher
    {
        Prize::whereKeyNot($prize->id)->update(['is_active' => false]);
        $spins = app(SpinService::class);
        $session = $spins->complete($spins->start(Player::factory()->create()));
        app(SpinLockService::class)->release($session);
        Prize::query()->update(['is_active' => true]);

        return $session->fresh()->result->voucher;
    }

    private function scan(string ...$codes)
    {
        $page = Livewire::test(RedeemVoucher::class);
        foreach ($codes as $code) {
            $page->set('codeInput', $code)->call('scan');
        }

        return $page;
    }

    private function counts(Prize $prize): array
    {
        $row = app(StockService::class)->summary($this->campaign)->firstWhere('prize.id', $prize->id);

        return [$row['in_hand'], $row['to_win'], $row['to_collect'], $row['unclaimed'], $row['handed_out']];
    }

    public function test_customer_code_then_item_hands_it_over_and_moves_the_stock(): void
    {
        $voucher = $this->win($this->keycap);
        $this->assertTrue($voucher->expires_at->equalTo($this->campaign->fresh()->ends_at));
        $this->assertSame([10, 9, 1, 0, 0], $this->counts($this->keycap));

        $this->scan($voucher->code)->assertSee('Step 2 of 2: Scan the Keycap')->assertDontSee('Confirm Redeem');
        $this->assertFalse($voucher->fresh()->isRedeemed());

        $this->scan($voucher->code, $this->keycap->itemCode())->assertSet('pending', null)->assertSee('Keycap handed over');

        $this->assertTrue($voucher->fresh()->isRedeemed());
        $this->assertSame([9, 9, 0, 0, 1], $this->counts($this->keycap));
        $move = StockMovement::sole();
        $this->assertSame(['out', -1, $voucher->id, $this->staff->id], [$move->type, $move->quantity, $move->voucher_id, $move->user_id]);
    }

    public function test_the_same_code_cannot_collect_twice(): void
    {
        $this->keycap->update(['staff_redemption_reminder' => 'Check the invoice.']);
        $voucher = $this->win($this->keycap);
        $first = $this->scan($voucher->code);
        $second = $this->scan($voucher->code);

        $first->set('codeInput', $this->keycap->itemCode())->call('scan')->assertSee('handed over');
        // A second counter that had already opened the same code.
        $second->set('codeInput', $this->keycap->itemCode())->call('scan')->assertSet('error', 'This prize has already been claimed.');
        $this->scan($voucher->code, $this->keycap->itemCode())->assertSee('Already claimed. Do not hand out.')->assertSee('Aina')->assertNotDispatched('voucher-reminder');

        $this->assertSame(1, StockMovement::count());
        $this->expectException(UniqueConstraintViolationException::class);
        app(StockService::class)->handOut($voucher, $this->keycap, $this->staff);
    }

    public function test_the_wrong_item_or_no_item_is_refused(): void
    {
        $bag = $this->item('Shopping Bag', 5);
        $voucher = $this->win($this->keycap);

        $this->scan($voucher->code, $bag->itemCode())->assertSet('error', 'Wrong item. This customer won Keycap, but you scanned Shopping Bag.');
        $this->scan($voucher->code, '999')->assertSet('error', 'That barcode does not match. This customer won Keycap.');
        $this->scan($voucher->code)->call('confirmRedeem')->assertSet('error', 'Scan the item before handing it over.');
        // The customer's code read twice by the camera is not an item.
        $this->scan($voucher->code, $voucher->code)->assertSet('error', null)->assertSet('pending.code', $voucher->code);
        $this->scan($bag->itemCode())->assertSet('error', "That is the barcode on the Shopping Bag. Scan the customer's QR code first.");

        $this->assertFalse($voucher->fresh()->isRedeemed());
        $this->assertSame(0, StockMovement::count());
    }

    public function test_an_expired_code_cannot_collect_and_the_item_counts_as_unclaimed(): void
    {
        $voucher = $this->win($this->keycap);
        $this->travel(6)->days();

        $this->scan($voucher->code, $this->keycap->itemCode())->assertSee('Expired. Do not hand out.');
        $this->assertSame([10, 9, 0, 1, 0], $this->counts($this->keycap));

        app(VoucherRotationService::class)->rotate($voucher->fresh());
        $this->assertSame([10, 10, 0, 0, 0], $this->counts($this->keycap));
    }

    public function test_vouchers_need_no_item_scan(): void
    {
        $voucher = $this->win(Prize::factory()->for($this->campaign)->create(['type' => Prize::TYPE_VOUCHER]));

        $this->scan($voucher->code)->assertSee('Confirm Redeem')->call('confirmRedeem')->assertSet('error', null);
        $this->assertTrue($voucher->fresh()->isRedeemed());
        $this->assertSame(0, StockMovement::count());
    }

    public function test_the_public_screen_never_receives_the_code_but_the_winner_does(): void
    {
        Event::fake([SpinCompleted::class]);
        $player = Player::factory()->create();
        $session = app(SpinService::class)->start($player);

        $this->actingAs($player, 'player')->withHeader('User-Agent', 'iPhone Mobile')
            ->postJson(route('spin.complete', $session))->assertOk()
            ->assertJsonPath('result.voucher_code', $code = Voucher::sole()->code);

        Event::assertDispatched(SpinCompleted::class, fn ($event) => ! str_contains(json_encode($event->broadcastWith()), $code)
            && $event->payload['prize_name'] === 'Keycap');
        $this->assertStringNotContainsString($code, $this->getJson(route('live-view.active'))->content());
    }

    public function test_staff_can_add_stock_and_a_sold_out_prize_returns_with_its_odds(): void
    {
        $bag = $this->item('Shopping Bag', 1, ['weight' => 7]);
        $this->win($bag);
        $this->assertSame([0, 0], [$bag->fresh()->inventory_quantity, $bag->fresh()->weight]);

        Livewire::test(Stock::class)
            ->set('prizeId', $bag->id)->set('quantity', '0')->call('receive')->assertHasErrors('quantity')
            ->set('quantity', '25')->set('note', 'From HQ')->call('receive')->assertHasNoErrors()->assertSee('+25');

        $this->assertSame([25, 7], [$bag->fresh()->inventory_quantity, $bag->fresh()->weight]);
        $this->assertSame([26, 25, 1, 0, 0], $this->counts($bag));
    }

    public function test_page_access(): void
    {
        $this->get(route('admin.stock'))->assertOk()->assertSee('Keycap');
        $this->get(route('admin.stock.labels', ['prize' => $this->keycap->id]))->assertOk()->assertSee($this->keycap->itemCode());
        $this->get(route('admin.stock.export'))->assertForbidden();

        $this->actingAs(User::factory()->create(['is_admin' => true]), 'web');
        $this->win($this->keycap);
        app(StockService::class)->receive($this->keycap, 3, $this->staff, '=HYPERLINK("x")');
        $csv = $this->get(route('admin.stock.export'))->assertOk()->streamedContent();
        $this->assertStringContainsString("'=HYPERLINK", $csv);

        $this->actingAs(User::factory()->create(['is_admin' => false, 'is_staff' => false]), 'web');
        $this->get(route('admin.stock'))->assertForbidden();
    }

    public function test_item_barcodes_are_normalised_and_unique(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]), 'web');
        $bag = $this->item('Shopping Bag', 5);
        $edit = fn (Prize $prize, string $code) => Livewire::test(Prizes::class)->call('edit', $prize->id)->set('item_barcode', $code)->call('save');

        $edit($this->keycap, ' 0012345678905 ')->assertHasNoErrors();
        $this->assertSame('012345678905', $this->keycap->fresh()->itemCode());
        $edit($bag, '012345678905')->assertHasErrors('item_barcode');
        $edit($bag, $this->keycap->fresh()->itemCode())->assertHasErrors('item_barcode');
        $edit($bag, 'ITEM-00001')->assertHasErrors('item_barcode');

        $voucher = $this->win($this->keycap);
        $this->scan($voucher->code, '0012345678905')->assertSee('handed over');
    }

    public function test_editing_a_prize_does_not_undo_stock_that_moved_meanwhile(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]), 'web');
        $form = Livewire::test(Prizes::class)->call('edit', $this->keycap->id);
        $typed = Livewire::test(Prizes::class)->call('edit', $this->keycap->id)->set('inventory_quantity', 20);
        $this->win($this->keycap);

        $form->set('description', 'New')->call('save')->assertHasNoErrors();
        $this->assertSame([9, 'New'], [$this->keycap->fresh()->inventory_quantity, $this->keycap->fresh()->description]);
        $this->assertSame(0, StockMovement::count());

        $typed->call('save')->assertHasErrors('inventory_quantity')->call('save')->assertHasNoErrors();
        $this->assertSame(20, $this->keycap->fresh()->inventory_quantity);
        $this->assertSame(['adjust', 11], [StockMovement::sole()->type, StockMovement::sole()->quantity]);
    }

    public function test_resetting_test_data_restores_the_stock(): void
    {
        $voucher = $this->win($this->keycap);
        $this->scan($voucher->code, $this->keycap->itemCode());
        app(CampaignResetService::class)->reset($this->campaign);

        $this->assertSame(0, SpinSession::count());
        $this->assertSame([10, 10, 0, 0, 0], $this->counts($this->keycap));
        $this->assertSame(0, StockMovement::count());
    }
}
