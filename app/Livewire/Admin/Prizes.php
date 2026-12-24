<?php

namespace App\Livewire\Admin;

use App\Models\Campaign;
use App\Models\Prize;
use App\Models\Voucher;
use App\Services\PrizeSelectionService;
use App\Services\StockService;
use App\Support\ItemCode;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('components.layouts.admin', ['title' => 'Prizes'])]
class Prizes extends Component
{
    use WithFileUploads;

    /** Columns the admin can click to sort the table by. */
    public const SORTABLE_FIELDS = ['name', 'rarity', 'type', 'odds', 'stock', 'is_active'];

    public string $sortField = 'sort_order';

    public string $sortDirection = 'asc';

    public bool $showModal = false;

    public ?int $editingId = null;

    // Path of the image already stored for the prize being edited.
    public ?string $existingImagePath = null;

    // Form state
    public string $name = '';

    public ?string $description = null;

    public string $rarity = 'common';

    public string $type = 'physical';

    /** Barcode on a physical item's packaging; blank uses the app's own label. */
    public ?string $item_barcode = null;

    public $voucher_expiry_hours = null;

    /** Off: the slice takes the wheel's automatic navy/red. */
    public bool $custom_color = false;

    public ?string $color = self::DEFAULT_COLOR;

    public $win_percentage = null;

    public $weight = null;

    public bool $inventory_enabled = false;

    public $inventory_quantity = null;

    /** Stock when the form opened; spins may move it before the admin saves. */
    #[Locked]
    public ?int $loadedQuantity = null;

    public string $confetti_level = 'light';

    public ?string $redemption_message = null;

    public ?string $staff_redemption_reminder = null;

    public bool $is_active = true;

    public int $sort_order = 0;

    public int $segment_count = 1;

    /** Starting point of the colour picker. */
    public const DEFAULT_COLOR = '#12357a';

    /** Maximum wheel slots a single prize may occupy. */
    public const MAX_SEGMENT_COUNT = 10;

    /** Preset odds share (%) per rarity tier, used by autoDistributeByRarity(). */
    public const RARITY_SHARE = [
        'common' => 45,
        'uncommon' => 25,
        'rare' => 15,
        'epic' => 10,
        'legendary' => 5,
    ];

    // Uploaded image (TemporaryUploadedFile) or null.
    public $image = null;

    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'rarity' => ['required', Rule::in(Prize::RARITIES)],
            'type' => ['required', Rule::in(Prize::TYPES)],
            'item_barcode' => ['nullable', 'string', 'max:64', $this->barcodeIsFree(...)],
            'voucher_expiry_hours' => 'nullable|integer|min:1|max:8760',
            'custom_color' => 'boolean',
            'color' => ['exclude_unless:custom_color,true', 'required', 'regex:/^#[0-9a-f]{6}$/i'],
            'win_percentage' => 'nullable|numeric|min:0|max:100',
            'weight' => 'nullable|integer|min:0',
            'inventory_enabled' => 'boolean',
            'inventory_quantity' => 'nullable|integer|min:0',
            'confetti_level' => ['required', Rule::in(Prize::CONFETTI_LEVELS)],
            'redemption_message' => 'nullable|string',
            'staff_redemption_reminder' => 'nullable|string|max:1000',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
            'segment_count' => 'required|integer|min:1|max:'.self::MAX_SEGMENT_COUNT,
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ];
    }

    /** Two prizes sharing a barcode would let staff hand over the wrong one. */
    protected function barcodeIsFree(string $attribute, mixed $value, \Closure $fail): void
    {
        $code = ItemCode::normalize($value);

        if ($this->type !== Prize::TYPE_PHYSICAL || $code === '') {
            return;
        }

        if (str_starts_with($code, ItemCode::PREFIX)) {
            $fail('Leave this blank to use the label printed by the app.');
        } elseif ($other = Prize::query()
            ->where('campaign_id', Campaign::current()?->id)
            ->where('item_barcode', $code)
            ->whereKeyNot($this->editingId ?? 0)
            ->first()) {
            $fail("{$other->name} already uses this barcode.");
        }
    }

    public function create(): void
    {
        $this->reset([
            'editingId', 'name', 'description', 'win_percentage', 'weight',
            'inventory_quantity', 'redemption_message', 'staff_redemption_reminder', 'image', 'existingImagePath',
            'voucher_expiry_hours', 'item_barcode', 'loadedQuantity',
        ]);
        $this->rarity = 'common';
        $this->type = 'physical';
        $this->custom_color = false;
        $this->color = self::DEFAULT_COLOR;
        $this->confetti_level = 'light';
        $this->inventory_enabled = false;
        $this->is_active = true;
        $this->sort_order = 0;
        $this->segment_count = 1;
        $this->resetValidation();
        $this->showModal = true;
    }

    public function edit(int $id): void
    {
        $p = Prize::findOrFail($id);
        $this->editingId = $p->id;
        $this->name = $p->name;
        $this->description = $p->description;
        $this->rarity = $p->rarity;
        $this->type = $p->type;
        $this->item_barcode = $p->item_barcode;
        $this->voucher_expiry_hours = $p->voucher_expiry_hours;
        $this->custom_color = filled($p->color);
        $this->color = $p->color ?: self::DEFAULT_COLOR;
        $this->win_percentage = $p->win_percentage;
        $this->weight = $p->weight;
        $this->inventory_enabled = $p->inventory_enabled;
        $this->inventory_quantity = $this->loadedQuantity = $p->inventory_quantity;
        $this->confetti_level = $p->confetti_level;
        $this->redemption_message = $p->redemption_message;
        $this->staff_redemption_reminder = $p->staff_redemption_reminder;
        $this->is_active = $p->is_active;
        $this->segment_count = $p->segment_count;
        $this->sort_order = $p->sort_order;
        $this->existingImagePath = $p->image_path;
        $this->image = null;
        $this->resetValidation();
        $this->showModal = true;
    }

    public function save(StockService $stock): void
    {
        $campaign = Campaign::current();
        if (! $campaign) {
            $this->showModal = false;

            return;
        }

        // Blank number inputs arrive over the wire as empty strings, not
        // null. Left as '', `nullable|integer`/`nullable|numeric` don't
        // reliably treat it as absent, and it reaches the DB as a literal
        // '' — which MySQL's strict mode rejects for these integer/decimal
        // columns. Normalize before validating so a blank field actually
        // means "use the default" instead of a 500.
        foreach (['voucher_expiry_hours', 'win_percentage', 'weight', 'inventory_quantity'] as $field) {
            if ($this->{$field} === '') {
                $this->{$field} = null;
            }
        }

        $data = $this->validate();

        $data['staff_redemption_reminder'] = filled($data['staff_redemption_reminder'])
            ? trim($data['staff_redemption_reminder'])
            : null;

        $data['item_barcode'] = $data['type'] === Prize::TYPE_PHYSICAL
            ? (ItemCode::normalize($data['item_barcode']) ?: null)
            : null;

        $data['color'] ??= null; // automatic navy/red

        // Not columns: the image is stored separately below.
        unset($data['image'], $data['custom_color']);

        if ($this->image) {
            $data['image_path'] = $this->image->store('prizes', 'public');
        }

        $data['campaign_id'] = $campaign->id;

        $prize = DB::transaction(function () use ($data, $stock) {
            $existing = $this->editingId ? Prize::whereKey($this->editingId)->lockForUpdate()->first() : null;
            $before = $existing?->inventory_quantity;
            $typed = $data['inventory_quantity'] === null ? null : (int) $data['inventory_quantity'];

            // A spin, delivery or rotation moved the stock while the form was
            // open. Keep that, unless the admin typed a new count too.
            if ($existing && $before !== $this->loadedQuantity) {
                if ($typed !== $this->loadedQuantity) {
                    $this->loadedQuantity = $before;
                    $this->addError('inventory_quantity', "Stock changed to {$before} while you were editing. Check your number, then save again.");

                    return null;
                }
                $data['inventory_quantity'] = $typed = $before;
            }

            $prize = Prize::updateOrCreate(['id' => $this->editingId], $data);

            if ($prize->tracksStock()) {
                $stock->adjusted($prize, $typed - (int) $before, Auth::guard('web')->user(), $existing ? null : 'Starting stock');
            }

            return $prize;
        });

        if (! $prize) {
            return;
        }

        // Vouchers issued before this feature have no snapshot yet. Give
        // those still-pending legacy vouchers the first configured reminder,
        // while preserving non-null snapshots on vouchers issued with terms.
        if (filled($prize->staff_redemption_reminder)) {
            Voucher::query()
                ->where('prize_id', $prize->id)
                ->where('status', Voucher::STATUS_PENDING)
                ->whereNull('staff_redemption_reminder')
                ->update(['staff_redemption_reminder' => $prize->staff_redemption_reminder]);
        }

        $this->reset('image');
        $this->showModal = false;
        $this->dispatch('admin-toast', message: $this->editingId ? 'Prize updated.' : 'Prize created.');
    }

    public function delete(int $id): void
    {
        Prize::findOrFail($id)->delete();
        $this->dispatch('admin-toast', message: 'Prize deleted.');
    }

    /**
     * Inline odds edit from the index page — updates just the field the
     * current campaign mode actually uses (win_percentage in strict mode,
     * weight in weighted mode), without opening the edit modal.
     */
    public function updateOdds(int $prizeId, mixed $value): void
    {
        $campaign = Campaign::current();
        if (! $campaign) {
            return;
        }

        $prize = Prize::query()->where('campaign_id', $campaign->id)->find($prizeId);
        if (! $prize) {
            return;
        }

        $value = $value === '' || $value === null ? 0 : $value;

        if ($campaign->prize_mode === Campaign::MODE_STRICT) {
            $prize->win_percentage = round(min(100, max(0, (float) $value)), 4);
        } else {
            $prize->weight = max(0, (int) $value);
        }

        $prize->save();
        $this->dispatch('admin-toast', message: 'Odds updated.');
    }

    /**
     * One-click reset: recalculates odds for every active prize from a fixed
     * rarity-tier ratio (common gets the biggest share, legendary the
     * smallest), split evenly among prizes sharing a rarity, re-normalized
     * to only the rarities actually present so nothing is wasted on empty
     * tiers. Overwrites whatever was configured before.
     */
    public function autoDistributeByRarity(): void
    {
        $campaign = Campaign::current();
        if (! $campaign) {
            return;
        }

        $byRarity = $campaign->prizes()->where('is_active', true)->get()->groupBy('rarity');

        if ($byRarity->isEmpty()) {
            $this->dispatch('admin-toast', message: 'No active prizes to distribute.');

            return;
        }

        $presentShare = collect(self::RARITY_SHARE)->only($byRarity->keys())->sum();

        foreach ($byRarity as $rarity => $group) {
            $shareForRarity = ((self::RARITY_SHARE[$rarity] ?? 0) / $presentShare) * 100;
            $perPrize = $shareForRarity / $group->count();

            foreach ($group as $prize) {
                if ($campaign->prize_mode === Campaign::MODE_STRICT) {
                    $prize->win_percentage = round($perPrize, 2);
                } else {
                    // Scale the percentage share into a clean integer weight.
                    $prize->weight = max(1, (int) round($perPrize * 10));
                }
                $prize->save();
            }
        }

        $this->dispatch('admin-toast', message: 'Odds auto-distributed by rarity.');
    }

    /**
     * Clone a prize onto a new row (new id). Starts inactive so its odds/
     * weight don't instantly join the live pool alongside the original —
     * the admin reviews and activates it manually once it's been adjusted.
     */
    public function duplicate(int $id): void
    {
        $original = Prize::findOrFail($id);

        $clone = $original->replicate();
        $clone->is_active = false;
        $clone->item_barcode = null;
        $clone->save();

        $this->dispatch('admin-toast', message: 'Prize duplicated — review and activate it when ready.');
    }

    /**
     * Toggle sorting for a table column. Clicking the currently-sorted
     * column flips direction; clicking a different one switches to it
     * ascending. Unknown fields are ignored (defensive — component
     * properties are client-settable, so this keeps `sortBy()` itself, not
     * just the UI, the source of truth for which fields are sortable).
     */
    public function sortBy(string $field): void
    {
        if (! in_array($field, self::SORTABLE_FIELDS, true)) {
            return;
        }

        if ($this->sortField === $field) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortField = $field;
            $this->sortDirection = 'asc';
        }
    }

    public function render(PrizeSelectionService $prizeService)
    {
        $campaign = Campaign::current();

        $prizes = collect();

        if ($campaign) {
            $query = $campaign->prizes();
            $direction = $this->sortDirection === 'desc' ? 'desc' : 'asc';

            match ($this->sortField) {
                'name' => $query->orderBy('name', $direction),
                'type' => $query->orderBy('type', $direction),
                'is_active' => $query->orderBy('is_active', $direction),
                'rarity' => $query->orderByRaw(
                    'CASE rarity '
                    .collect(Prize::RARITIES)->map(fn (string $r, int $i) => "WHEN '{$r}' THEN {$i}")->implode(' ')
                    ." ELSE 99 END {$direction}"
                ),
                // "Odds" shows win_percentage in strict mode, weight in weighted mode —
                // sort by whichever column is actually on screen.
                'odds' => $query->orderBy(
                    $campaign->prize_mode === Campaign::MODE_STRICT ? 'win_percentage' : 'weight',
                    $direction,
                ),
                // Untracked stock displays as "∞" — treat it as larger than any real
                // quantity so it consistently sorts to the "most stock" end.
                'stock' => $query->orderByRaw(
                    "(CASE WHEN inventory_enabled = 1 AND inventory_quantity IS NOT NULL THEN inventory_quantity ELSE 999999999 END) {$direction}"
                ),
                default => $query->orderBy('sort_order'),
            };

            $prizes = $query->orderBy('id')->get();
        }

        $config = $campaign ? $prizeService->validateConfiguration($campaign) : null;

        return view('livewire.admin.prizes', [
            'campaign' => $campaign,
            'prizes' => $prizes,
            'config' => $config,
        ]);
    }
}
