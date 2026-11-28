<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A card's old addresses. When the address changes, the old one is stored here;
 * visitors who arrive at it (from a printed QR code, say) are sent to the new one.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('card_slug_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('card_id')->constrained()->cascadeOnDelete();
            $table->string('slug')->unique();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('card_slug_histories');
    }
};
