<?php

use App\Enums\MatchStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * La semilla pasa de un entero de 31 bits a 128 bits como 32 caracteres hexadecimales (CAP11-F01-AC14, GAP-015, GAP-032).
 * El índice único (user_id, seed) se conserva. Las partidas terminadas o abandonadas se conservan con su semilla antigua
 * escrita en hexadecimal; las `started` se abandonan, porque su `state.rng` es del generador anterior (mulberry32).
 *
 * Despliegue: migrar en ventana de mantenimiento (`php artisan down`, `migrate`, cambio de versión, `php artisan up`).
 * Si el código viejo siguiera sirviendo tras migrar, crearía partidas `started` con `state.rng` entero y, con el motor
 * nuevo, cada acción daría 503 y el jugador quedaría bloqueado hasta 24 h (GAP-033). El UPDATE es fila a fila (`each`):
 * se acepta con SQLite y con la ventana de mantenimiento. `down()` es lossy: ver su comentario.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('matches', function (Blueprint $table) {
            $table->string('seed', 32)->change();
        });

        DB::table('matches')->orderBy('id')->each(function ($row) {
            $seed = (string) $row->seed;
            if (preg_match('/^\d{1,19}$/', $seed) === 1) {
                DB::table('matches')->where('id', $row->id)->update(['seed' => str_pad(dechex((int) $seed), 32, '0', STR_PAD_LEFT)]);
            }
        });

        DB::table('matches')->where('status', MatchStatus::Started->value)->update(['status' => MatchStatus::Abandoned->value]);
    }

    public function down(): void
    {
        // Las semillas de 128 bits no caben en un entero: se conservan los 48 bits bajos (las antiguas, de 31 bits, vuelven tal cual).
        DB::table('matches')->orderBy('id')->each(function ($row) {
            DB::table('matches')->where('id', $row->id)->update(['seed' => (string) hexdec(substr((string) $row->seed, -12))]);
        });

        Schema::table('matches', function (Blueprint $table) {
            $table->unsignedBigInteger('seed')->using('seed::bigint')->change(); // `using` solo afecta a Postgres
        });
    }
};
