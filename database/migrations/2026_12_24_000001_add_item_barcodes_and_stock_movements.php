<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('prizes', function (Blueprint $table) {
            $table->string('item_barcode', 64)->nullable()->after('type');
        });

        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('campaign_id')->constrained()->cascadeOnDelete();
            // The log outlives a deleted prize, code or staff account.
            $table->foreignId('prize_id')->nullable()->constrained()->nullOnDelete();
            $table->string('item_name');
            $table->string('type', 16);
            $table->integer('quantity');
            // Unique: the database itself refuses a second handover of one win.
            $table->foreignId('voucher_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('note')->nullable();
            $table->timestamps();

            $table->index(['campaign_id', 'created_at']);
        });

        // Staff now look up physical prizes too, so remind them of the event's
        // minimum spend there as well.
        DB::table('prizes')
            ->whereIn('campaign_id', DB::table('campaigns')->where('slug', 'tech-reset-roadshow-2026')->select('id'))
            ->where('type', 'physical')
            ->whereNull('staff_redemption_reminder')
            ->update(['staff_redemption_reminder' => "Check the customer's invoice is RM300 or above."]);
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
        Schema::table('prizes', fn (Blueprint $table) => $table->dropColumn('item_barcode'));
    }
};
