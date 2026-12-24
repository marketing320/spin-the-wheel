<?php

namespace App\Models;

use App\Support\ItemCode;
use App\Support\PrizeArt;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class Prize extends Model
{
    use HasFactory;

    public const RARITIES = ['common', 'uncommon', 'rare', 'epic', 'legendary'];

    public const CONFETTI_LEVELS = ['light', 'medium', 'strong', 'heavy', 'max'];

    public const TYPE_PHYSICAL = 'physical';

    public const TYPE_VOUCHER = 'voucher';

    public const TYPES = [self::TYPE_PHYSICAL, self::TYPE_VOUCHER];

    protected $fillable = [
        'campaign_id',
        'name',
        'description',
        'image_path',
        'rarity',
        'type',
        'item_barcode',
        'voucher_expiry_hours',
        'color',
        'win_percentage',
        'base_win_percentage',
        'weight',
        'base_weight',
        'inventory_quantity',
        'inventory_enabled',
        'confetti_level',
        'redemption_message',
        'staff_redemption_reminder',
        'is_active',
        'sort_order',
        'segment_count',
    ];

    protected $casts = [
        'win_percentage' => 'decimal:4',
        'base_win_percentage' => 'decimal:4',
        'weight' => 'integer',
        'base_weight' => 'integer',
        'inventory_quantity' => 'integer',
        'inventory_enabled' => 'boolean',
        'voucher_expiry_hours' => 'integer',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
        'segment_count' => 'integer',
    ];

    /**
     * Whenever a prize is saved with its tracked inventory at (or below) zero,
     * its odds columns are forced to zero too — a sold-out prize should never
     * show non-zero odds on the admin Prizes page. This only catches
     * save()-based writes (e.g. the admin edit form); the decrement() used to
     * reserve stock during a live spin issues a raw single-column SQL update
     * and never fires this, so PrizeSelectionService::selectAndReserve()
     * handles that path explicitly.
     *
     * While the prize is in stock we also snapshot its configured odds into the
     * base_* columns. Those survive the sell-out zeroing above, so an
     * unredeemed voucher rotated back onto the wheel can restore the prize's
     * original win_percentage / weight (see VoucherRotationService).
     */
    protected static function booted(): void
    {
        static::saving(function (Prize $prize) {
            if ($prize->isOutOfStock()) {
                $prize->win_percentage = 0;
                $prize->weight = 0;

                return;
            }

            $prize->base_win_percentage = $prize->win_percentage;
            $prize->base_weight = $prize->weight;
        });
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class);
    }

    /**
     * Whether tracked inventory has run out. Only meaningful when this prize
     * actually tracks inventory — untracked prizes are never "out of stock".
     */
    public function isOutOfStock(): bool
    {
        return $this->inventory_enabled && $this->inventory_quantity !== null && $this->inventory_quantity <= 0;
    }

    /**
     * Whether this prize can currently be won (active + in stock).
     */
    public function isWinnable(): bool
    {
        return $this->is_active && ! $this->isOutOfStock();
    }

    public function imageUrl(): ?string
    {
        if (! $this->image_path) {
            return null;
        }

        return Storage::disk('public')->url($this->image_path);
    }

    /** The uploaded image, or a drawn stand-in that suits the prize's name. */
    public function pictureUrl(): string
    {
        return $this->imageUrl() ?? PrizeArt::url($this);
    }

    public function isVoucher(): bool
    {
        return $this->type === self::TYPE_VOUCHER;
    }

    /** Whether a limited number of this prize exists. */
    public function tracksStock(): bool
    {
        return $this->inventory_enabled && $this->inventory_quantity !== null;
    }

    /**
     * What staff scan on the item itself: the barcode on its packaging, or one
     * the app gives it to print as a label.
     */
    public function itemCode(): string
    {
        return $this->item_barcode ?: ItemCode::PREFIX.str_pad((string) $this->id, 5, '0', STR_PAD_LEFT);
    }

    /**
     * Put units back on the wheel, with the odds the prize had before it sold
     * out. Call on a row locked for update. Unlimited prizes have no count.
     */
    public function restock(int $units): void
    {
        if (! $this->tracksStock()) {
            return;
        }

        $this->inventory_quantity += $units;
        $this->win_percentage = $this->base_win_percentage ?? $this->win_percentage;
        $this->weight = $this->base_weight ?? $this->weight;
        $this->save();
    }
}
