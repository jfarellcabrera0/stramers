<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Tutorial (v0.4/07): `matches.mode` gana el valor `tutorial` (8 caracteres: la columna era `string(6)` y en Postgres no cabe) y los
 * usuarios guardan su estado del tutorial (`pending`, `skipped` o `completed`) y cuándo cobraron el sobre gratis. Los dos campos
 * de usuario los usan v0.4/08 (saltar, repetir) y v0.4/09 (recompensa): aquí solo se crean, con `pending` por omisión.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('matches', function (Blueprint $table) {
            $table->string('mode', 16)->default('single')->change();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('tutorial_status', 10)->default('pending');
            $table->timestamp('tutorial_rewarded_at')->nullable();
        });
    }

    public function down(): void
    {
        // Las partidas de tutorial no caben en el esquema anterior (la columna vuelve a 6 caracteres).
        DB::table('matches')->where('mode', 'tutorial')->delete();

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['tutorial_status', 'tutorial_rewarded_at']);
        });

        Schema::table('matches', function (Blueprint $table) {
            $table->string('mode', 6)->default('single')->change();
        });
    }
};
