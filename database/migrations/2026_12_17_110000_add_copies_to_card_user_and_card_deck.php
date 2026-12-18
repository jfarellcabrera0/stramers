<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Copias de una carta (GAP-095): una fila por jugador y carta (o mazo y carta) con el número de copias. */
    public function up(): void
    {
        Schema::table('card_user', function (Blueprint $table) {
            $table->unsignedTinyInteger('copies')->default(1);
        });
        Schema::table('card_deck', function (Blueprint $table) {
            $table->unsignedTinyInteger('copies')->default(1);
        });
    }

    public function down(): void
    {
        Schema::table('card_deck', fn (Blueprint $table) => $table->dropColumn('copies'));
        Schema::table('card_user', fn (Blueprint $table) => $table->dropColumn('copies'));
    }
};
