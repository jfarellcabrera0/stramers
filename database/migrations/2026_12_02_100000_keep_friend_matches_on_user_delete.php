<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Borrar una cuenta conserva las partidas entre amigos para el otro jugador (v0.3.1/01, CAP18-F03-AC04, GAP-061): `user_id` (canal 0)
 * pasa a nullable y, junto con `opponent_id` (canal 1, ya nullable), de `cascadeOnDelete` a `nullOnDelete`; el rival nulo se muestra
 * como «Jugador eliminado». Las partidas contra la IA ya no caen en cascada: `DeleteUser` las borra a mano, y una partida entre
 * amigos que se queda con los dos lados nulos también. SQLite recrea la tabla en cada cambio (Laravel lo hace solo); Postgres usa
 * ALTER. `down()` borra las partidas con un lado nulo, que el esquema anterior no admite.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('matches', fn (Blueprint $table) => $table->dropForeign(['user_id']));
        Schema::table('matches', fn (Blueprint $table) => $table->unsignedBigInteger('user_id')->nullable()->change());
        Schema::table('matches', fn (Blueprint $table) => $table->foreign('user_id')->references('id')->on('users')->nullOnDelete());

        Schema::table('matches', fn (Blueprint $table) => $table->dropForeign(['opponent_id']));
        Schema::table('matches', fn (Blueprint $table) => $table->foreign('opponent_id')->references('id')->on('users')->nullOnDelete());
    }

    public function down(): void
    {
        DB::table('matches')->whereNull('user_id')->orWhere(fn ($query) => $query->where('mode', 'friend')->whereNull('opponent_id'))->delete();

        Schema::table('matches', fn (Blueprint $table) => $table->dropForeign(['opponent_id']));
        Schema::table('matches', fn (Blueprint $table) => $table->foreign('opponent_id')->references('id')->on('users')->cascadeOnDelete());

        Schema::table('matches', fn (Blueprint $table) => $table->dropForeign(['user_id']));
        Schema::table('matches', fn (Blueprint $table) => $table->unsignedBigInteger('user_id')->nullable(false)->change());
        Schema::table('matches', fn (Blueprint $table) => $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete());
    }
};
