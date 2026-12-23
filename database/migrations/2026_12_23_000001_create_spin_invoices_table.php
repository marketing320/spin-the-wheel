<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One row per invoice that has been spent on a spin.
        Schema::create('spin_invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('campaign_id')->constrained()->cascadeOnDelete();
            $table->foreignId('player_id')->constrained()->cascadeOnDelete();
            $table->foreignId('spin_session_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('invoice_number', 50);
            // Normalised form, so "INV-001" and "inv 001" count as one invoice.
            $table->string('invoice_key', 50);
            $table->timestamps();

            $table->unique(['campaign_id', 'invoice_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('spin_invoices');
    }
};
