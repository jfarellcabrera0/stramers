<?php

use App\Enums\MatchStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * El azar pasa de sfc32 (`state.rng` de 4 enteros) a ChaCha20 (6 enteros, GAP-041). Las partidas `started` guardadas con el
 * estado antiguo no se pueden seguir jugando: pasan a `abandoned` (sin recompensa ni cambios de monedas o XP), como en GAP-033.
 * Migrar en ventana de mantenimiento, igual que la semilla de 128 bits.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('matches')->where('status', MatchStatus::Started->value)->orderBy('id')->each(function ($row) {
            $rng = json_decode((string) $row->state, true)['rng'] ?? null;
            if (is_array($rng) && count($rng) !== 6) {
                DB::table('matches')->where('id', $row->id)->update(['status' => MatchStatus::Abandoned->value]);
            }
        });
    }

    public function down(): void
    {
        // Una partida abandonada no vuelve a estar en curso.
    }
};
