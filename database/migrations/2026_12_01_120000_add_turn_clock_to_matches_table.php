<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tiempo de turno de las partidas entre amigos (v0.3/08, CAP18-F02-AC04 y AC05): `turn_ends_at` es el plazo del turno en curso,
 * que fija el servidor al empezar cada turno (nulo en las de la IA y en las terminadas), y `timeouts_0`/`timeouts_1` cuentan los
 * turnos agotados SEGUIDOS de cada canal (vuelven a 0 cuando ese jugador actúa).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('matches', function (Blueprint $table) {
            $table->timestamp('turn_ends_at')->nullable()->index();
            $table->unsignedTinyInteger('timeouts_0')->default(0);
            $table->unsignedTinyInteger('timeouts_1')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('matches', function (Blueprint $table) {
            $table->dropIndex(['turn_ends_at']);
            $table->dropColumn(['turn_ends_at', 'timeouts_0', 'timeouts_1']);
        });
    }
};
