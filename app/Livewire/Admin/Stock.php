<?php

namespace App\Livewire\Admin;

use App\Models\Campaign;
use App\Models\Prize;
use App\Models\StockMovement;
use App\Services\StockService;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

/** Physical stock: what should be in hand, deliveries, and every movement. */
#[Layout('components.layouts.admin', ['title' => 'Stock'])]
class Stock extends Component
{
    use WithPagination;

    public $prizeId = '';

    public $quantity = '';

    public string $note = '';

    public function receive(StockService $stock): void
    {
        $user = Auth::guard('web')->user();
        abort_unless((bool) $user?->canAccessStaffTools(), 403);

        $this->validate([
            'prizeId' => 'required|integer',
            'quantity' => 'required|integer|min:1|max:'.StockService::MAX_RECEIVE,
            'note' => 'nullable|string|max:255',
        ], attributes: ['prizeId' => 'item']);

        $prize = Campaign::current()?->prizes()->where('type', Prize::TYPE_PHYSICAL)->find($this->prizeId);

        if (! $prize?->tracksStock()) {
            $this->addError('prizeId', 'Stock is not tracked for this item. An admin can turn it on in Prizes.');

            return;
        }

        $stock->receive($prize, (int) $this->quantity, $user, $this->note);

        $this->dispatch('admin-toast', message: "{$this->quantity} × {$prize->name} added to stock.");
        $this->reset('prizeId', 'quantity', 'note');
        $this->resetPage();
    }

    public function render(StockService $stock)
    {
        $campaign = Campaign::current();

        return view('livewire.admin.stock', [
            'campaign' => $campaign,
            'items' => $campaign ? $stock->summary($campaign) : collect(),
            'movements' => StockMovement::query()
                ->where('campaign_id', $campaign?->id)
                ->with(['user:id,name', 'voucher:id,code'])
                ->latest('id')
                ->paginate(20),
            'isAdmin' => (bool) Auth::guard('web')->user()?->isAdmin(),
        ]);
    }
}
