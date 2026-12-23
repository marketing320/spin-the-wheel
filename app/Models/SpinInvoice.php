<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** An invoice that has been spent on a spin. */
class SpinInvoice extends Model
{
    protected $fillable = [
        'campaign_id',
        'player_id',
        'spin_session_id',
        'invoice_number',
        'invoice_key',
    ];

    public function spinSession(): BelongsTo
    {
        return $this->belongsTo(SpinSession::class);
    }
}
