<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The event was first seeded with arcade slice colours. Clearing them lets its
 * wheel use the automatic navy and red of the printed poster. Other campaigns
 * keep the colours chosen for them.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('prizes')
            ->whereIn('campaign_id', DB::table('campaigns')->where('slug', 'tech-reset-roadshow-2026')->select('id'))
            ->update(['color' => null]);
    }

    public function down(): void
    {
        // The old colours can be set again per prize in the admin panel.
    }
};
