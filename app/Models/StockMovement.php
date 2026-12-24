<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One line of the physical-stock log. Written by App\Services\StockService. */
class StockMovement extends Model
{
    public const TYPE_IN = 'in';

    public const TYPE_OUT = 'out';

    /** An admin undid a redemption, so the item came back. */
    public const TYPE_UNDO = 'undo';

    /** An admin corrected the count on the Prizes page. */
    public const TYPE_ADJUST = 'adjust';

    protected $fillable = [
        'campaign_id',
        'prize_id',
        'item_name',
        'type',
        'quantity',
        'voucher_id',
        'user_id',
        'note',
    ];

    protected $casts = ['quantity' => 'integer'];

    public function prize(): BelongsTo
    {
        return $this->belongsTo(Prize::class);
    }

    public function voucher(): BelongsTo
    {
        return $this->belongsTo(Voucher::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function typeLabel(): string
    {
        return match ($this->type) {
            self::TYPE_IN => 'Stock in',
            self::TYPE_OUT => 'Handed out',
            self::TYPE_UNDO => 'Undone',
            default => 'Correction',
        };
    }
}
