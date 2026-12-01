<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Presencia en las partidas entre amigos (v0.3/09, GAP-056): último latido de cada canal y, si uno está desconectado, cuál y
 * desde cuándo (la derrota por abandono cuenta los 2 minutos desde `away_since`). Nulos = nunca ha latido (cuenta `created_at`).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('matches', function (Blueprint $table) {
            $table->timestamp('seen_at_0')->nullable();
            $table->timestamp('seen_at_1')->nullable();
            $table->unsignedTinyInteger('away_channel')->nullable();
            $table->timestamp('away_since')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('matches', function (Blueprint $table) {
            $table->dropColumn(['seen_at_0', 'seen_at_1', 'away_channel', 'away_since']);
        });
    }
};
