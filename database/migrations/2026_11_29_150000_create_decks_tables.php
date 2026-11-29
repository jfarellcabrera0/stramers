<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('decks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name', 30);
            $table->timestamps();

            $table->index('user_id');
        });

        Schema::create('card_deck', function (Blueprint $table) {
            $table->foreignId('deck_id')->constrained()->cascadeOnDelete();
            $table->foreignId('card_id')->constrained();

            // Una carta no puede repetirse dentro de un mazo.
            $table->unique(['deck_id', 'card_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('card_deck');
        Schema::dropIfExists('decks');
    }
};
