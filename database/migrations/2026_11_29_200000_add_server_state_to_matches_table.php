<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('matches', function (Blueprint $table) {
            $table->string('status', 10)->default('started');
            $table->string('difficulty', 6)->default('normal');
            $table->json('catalog_snapshot')->nullable();
            $table->json('state')->nullable();
            $table->unsignedInteger('seq')->default(0);
            $table->json('last_response')->nullable();
            $table->json('stats')->nullable();
            $table->unsignedInteger('reward_coins')->default(0);
            $table->unsignedInteger('xp')->default(0);
            $table->timestamp('finished_at')->nullable();
            $table->index(['user_id', 'status']);
        });

        // Mientras la partida está en curso no hay resultado ni turnos.
        Schema::table('matches', function (Blueprint $table) {
            $table->string('result', 4)->nullable()->change();
            $table->unsignedSmallInteger('turns')->nullable()->change();
        });

        // Las partidas de v0.1 (resultado enviado por el navegador) quedan como terminadas, sin recompensas.
        DB::table('matches')->update(['status' => 'finished', 'finished_at' => DB::raw('created_at')]);
    }

    public function down(): void
    {
        // Las partidas en curso no tienen resultado y no caben en el esquema anterior.
        DB::table('matches')->whereNull('result')->delete();

        Schema::table('matches', function (Blueprint $table) {
            $table->dropIndex(['user_id', 'status']);
            $table->dropColumn(['status', 'difficulty', 'catalog_snapshot', 'state', 'seq', 'last_response', 'stats', 'reward_coins', 'xp', 'finished_at']);
        });
        Schema::table('matches', function (Blueprint $table) {
            $table->string('result', 4)->nullable(false)->change();
            $table->unsignedSmallInteger('turns')->nullable(false)->change();
        });
    }
};
