<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Partidas entre amigos (ADR-0008, v0.3/06): `user_id` es el canal 0 y `opponent_id` el canal 1. `mode` distingue la
 * partida contra la IA (`single`, todas las anteriores) de la de amigos (`friend`), que no pasa por `Progression`.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('matches', function (Blueprint $table) {
            $table->string('mode', 6)->default('single');
            $table->foreignId('opponent_id')->nullable()->constrained('users')->cascadeOnDelete();
            $table->foreignId('opponent_deck_id')->nullable()->constrained('decks')->nullOnDelete();
        });
    }

    public function down(): void
    {
        // Las partidas entre amigos no caben en el esquema anterior.
        DB::table('matches')->where('mode', 'friend')->delete();

        Schema::table('matches', function (Blueprint $table) {
            $table->dropConstrainedForeignId('opponent_deck_id');
            $table->dropConstrainedForeignId('opponent_id');
            $table->dropColumn('mode');
        });
    }
};
