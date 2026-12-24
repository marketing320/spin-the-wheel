<?php

namespace Tests\Feature;

use App\Events\SpinCompleted;
use App\Livewire\Admin\Prizes;
use App\Livewire\Admin\RedeemVoucher;
use App\Livewire\Admin\Stock;
use App\Livewire\Admin\Vouchers;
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
use App\Services\VoucherService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Livewire\Livewire;
use Tests\TestCase;

class PrizeStockTest extends TestCase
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

        return [$row['in_stock'], $row['to_win'], $row['won'], $row['expired'], $row['redeemed']];
    }

    public function test_customer_code_then_item_hands_it_over_and_moves_the_stock(): void
    {
        $voucher = $this->win($this->keycap);
        $this->assertTrue($voucher->expires_at->equalTo($this->campaign->fresh()->ends_at));
        $this->assertSame([10, 9, 1, 0, 0], $this->counts($this->keycap));

        $this->scan($voucher->code)->assertSee('role="dialog"', false)->assertSee('Or scan the barcode on the item')->assertSee('Hand over');
        $this->assertFalse($voucher->fresh()->isRedeemed());

        $this->scan($voucher->code, $this->keycap->itemCode())->assertSet('pending', null)->assertSee('Redeemed: Keycap');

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

        $first->set('codeInput', $this->keycap->itemCode())->call('scan')->assertSee('Redeemed: Keycap');
        // A second counter that had already opened the same code.
        $second->set('codeInput', $this->keycap->itemCode())->call('scan')->assertSee('Already redeemed')->assertSee('with Aina')->assertSet('done', null);
        $this->scan($voucher->code, $this->keycap->itemCode())->assertSee('Do not hand out.')->assertSee('Aina')->assertDontSee('Check the invoice.');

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
        $this->scan($voucher->code, '')->assertSet('error', 'Scan or type the barcode on the item, or press Hand over.');
        // The customer's code read twice by the camera is not an item.
        Livewire::test(RedeemVoucher::class)->set('codeInput', $voucher->code)->call('scan', true)
            ->set('codeInput', $voucher->code)->call('scan', true)
            ->assertSet('error', null)->assertSet('pending.code', $voucher->code);
        $this->scan($voucher->code, $voucher->code)->assertSee('the customer&#039;s code again', false);
        $this->scan($bag->itemCode())->assertSet('error', "That is the barcode on the Shopping Bag. Scan the customer's QR code first.");

        $this->assertFalse($voucher->fresh()->isRedeemed());
        $this->assertSame(0, StockMovement::count());
    }

    public function test_one_press_redeems_vouchers_and_physical_prizes_the_same_way(): void
    {
        $voucherPrize = Prize::factory()->for($this->campaign)->create(['name' => 'RM10', 'type' => Prize::TYPE_VOUCHER]);

        foreach ([$this->keycap, $voucherPrize] as $prize) {
            $voucher = $this->win($prize);
            $page = $this->scan($voucher->code)->assertSee('Hand over')->assertSee($prize->name);
            $this->assertFalse($voucher->fresh()->isRedeemed());

            // A button press for a prize no longer on screen does nothing.
            $page->call('handOver', $voucher->id + 100);
            $this->assertFalse($voucher->fresh()->isRedeemed());

            $page->call('handOver', $voucher->id)->assertSet('pending', null)->assertSee("Redeemed: {$prize->name}");
            $this->assertTrue($voucher->fresh()->isRedeemed());
            $this->scan($voucher->code)->assertSee('Do not hand out.')->assertDontSee('wire:click="handOver', false);
        }

        $this->assertSame([['Keycap', -1, 'Item not scanned'], ['RM10', -1, null]], StockMovement::orderBy('id')->get()
            ->map(fn ($move) => [$move->item_name, $move->quantity, $move->note])->all());
    }

    public function test_the_code_leaves_the_customers_screens_once_redeemed(): void
    {
        foreach ([Prize::TYPE_PHYSICAL, Prize::TYPE_VOUCHER] as $type) {
            $voucher = $this->win($this->item("Prize {$type}", 5, ['type' => $type, 'redemption_message' => 'Show this QR code']));
            $qr = route('voucher.qr', $voucher->code);
            $ticket = fn (string $status) => $this->getJson(route('voucher.ticket', ['code' => $voucher->code, 'status' => $status]))->assertOk();
            $pages = [route('spin.result', $voucher->spinResult->spin_session_id), route('player.prizes')];
            $this->actingAs($voucher->player, 'player')->withHeader('User-Agent', 'iPhone Mobile');

            foreach ($pages as $page) {
                $this->get($page)->assertOk()->assertSee($qr, false);
            }
            $this->get($qr)->assertOk();
            $this->assertStringContainsString($qr, $ticket('')->json('html'));
            $ticket('pending')->assertExactJson(['status' => 'pending', 'html' => null]);

            app(VoucherService::class)->redeem($voucher, $this->staff);

            $html = $ticket('pending')->assertJsonPath('status', 'redeemed')->json('html');
            $this->assertStringContainsString('Redeemed', $html);
            $this->assertStringNotContainsString('<img', $html);
            foreach ($pages as $page) {
                $this->get($page)->assertOk()->assertDontSee($qr, false)->assertSee('Redeemed');
            }
            $this->get($qr)->assertStatus(410);
            $this->get(route('voucher.barcode', $voucher->code))->assertStatus(410);
        }
    }

    public function test_an_expired_code_leaves_the_customers_screen_too(): void
    {
        $voucher = $this->win($this->keycap);
        $this->travel(6)->days();

        $html = $this->getJson(route('voucher.ticket', ['code' => $voucher->code, 'status' => 'pending']))->assertJsonPath('status', 'expired')->json('html');
        $this->assertStringNotContainsString('<img', $html);
        $this->get(route('voucher.qr', $voucher->code))->assertStatus(410);
    }

    public function test_only_admins_can_undo_and_the_code_then_works_once_more(): void
    {
        $voucher = $this->win($this->keycap);
        $this->scan($voucher->code)->call('handOver', $voucher->id);

        Livewire::test(Vouchers::class)->assertDontSee('Undo')->call('undo', $voucher->id)->assertForbidden();
        $this->assertTrue($voucher->fresh()->isRedeemed());

        $this->actingAs(User::factory()->create(['is_admin' => true, 'name' => 'Boss']), 'web');
        $page = Livewire::test(Vouchers::class)->assertSee('Undo')->call('undo', $voucher->id)->call('undo', $voucher->id)->assertSee('by Boss');

        $this->assertTrue($voucher->fresh()->isRedeemable());
        $this->assertSame([10, 9, 1, 0, 0], $this->counts($this->keycap));
        $this->assertSame(['Aina', 'Boss'], [$voucher->fresh()->undo_log[0]['redeemed_by'], $voucher->fresh()->undo_log[0]['undone_by']]);
        $this->assertSame([-1, 1], StockMovement::orderBy('id')->pluck('quantity')->all());

        $this->scan($voucher->code, $this->keycap->itemCode())->assertSee('Redeemed: Keycap');
        $this->scan($voucher->code)->assertSee('Already redeemed');
        $this->assertSame(-1, (int) StockMovement::sum('quantity'));
        $this->get(route('admin.vouchers'))->assertOk();
        $this->get(route('admin.stock'))->assertOk()->assertSee('Undone');
    }

    public function test_an_expired_code_cannot_collect_and_the_item_counts_as_unclaimed(): void
    {
        $voucher = $this->win($this->keycap);
        $this->travel(6)->days();

        $this->scan($voucher->code, $this->keycap->itemCode())->assertSee('Do not hand out.');
        $this->assertSame([10, 9, 0, 1, 0], $this->counts($this->keycap));

        app(VoucherRotationService::class)->rotate($voucher->fresh());
        $this->assertSame([10, 10, 0, 0, 0], $this->counts($this->keycap));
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

    public function test_vouchers_are_counted_and_stocked_like_physical_items(): void
    {
        $voucherPrize = $this->item('RM10 Voucher', 20, ['type' => Prize::TYPE_VOUCHER]);
        $this->assertSame([20, 20, 0, 0, 0], $this->counts($voucherPrize));

        $voucher = $this->win($voucherPrize);
        $this->assertSame([20, 19, 1, 0, 0], $this->counts($voucherPrize));

        $this->scan($voucher->code)->call('handOver', $voucher->id);
        $this->assertSame([19, 19, 0, 0, 1], $this->counts($voucherPrize));

        app(VoucherService::class)->undoRedemption($voucher->fresh(), $this->staff);
        $this->assertSame([20, 19, 1, 0, 0], $this->counts($voucherPrize));

        Livewire::test(Stock::class)->assertSee('RM10 Voucher')->assertSee('Keycap')
            ->set('prizeId', $voucherPrize->id)->set('quantity', '5')->call('receive')->assertHasNoErrors();
        $this->assertSame([25, 24, 1, 0, 0], $this->counts($voucherPrize));
        $this->assertSame([-1, 1, 5], StockMovement::orderBy('id')->pluck('quantity')->all());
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
        $this->scan($voucher->code, '0012345678905')->assertSee('Redeemed: Keycap');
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
