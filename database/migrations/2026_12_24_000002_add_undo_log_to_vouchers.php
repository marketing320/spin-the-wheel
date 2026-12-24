<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Who undid a redemption, when, and whose redemption it was. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vouchers', fn (Blueprint $table) => $table->json('undo_log')->nullable()->after('redeemed_by'));
    }

    public function down(): void
    {
        Schema::table('vouchers', fn (Blueprint $table) => $table->dropColumn('undo_log'));
    }
};
