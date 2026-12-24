<?php

namespace App\Livewire\Admin;

use App\Models\Campaign;
use App\Models\StockMovement;
use App\Services\StockService;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

/** Stock of every prize: what is left, new stock coming in, and every movement. */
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
        ], attributes: ['prizeId' => 'prize']);

        $prize = Campaign::current()?->prizes()->find($this->prizeId);

        if (! $prize?->tracksStock()) {
            $this->addError('prizeId', 'Stock is not tracked for this prize. An admin can turn it on in Prizes.');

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
