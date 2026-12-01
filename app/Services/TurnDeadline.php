<?php

namespace App\Services;

use App\Enums\MatchStatus;
use App\Jobs\TurnTimeout;
use App\Models\GameMatch;
use Carbon\CarbonInterface;

/**
 * Plazo de turno de las partidas entre amigos (CAP18-F02-AC04, OT-010, GAP-053): el plazo lo fija el servidor al empezar cada
 * turno y vence con un trabajo retrasado en la cola (`TurnTimeout`) respaldado por la barrida del programador. El navegador
 * solo recibe los milisegundos que quedan según la hora del servidor.
 */
class TurnDeadline
{
    public function seconds(): int
    {
        return max(1, (int) config('stramers.turn_seconds'));
    }

    /** El plazo de un turno que empieza ahora. */
    public function newDeadline(): CarbonInterface
    {
        return now()->addSeconds($this->seconds())->startOfSecond(); // la columna guarda segundos enteros
    }

    /**
     * Programa el vencimiento del turno `$turn` en su plazo, tras el commit de quien llama. Un fallo de la cola no tumba nada:
     * la barrida de `matches:expire-turns` pasa el turno igual (GAP-053).
     */
    public function schedule(int $matchId, int $turn, CarbonInterface $deadline): void
    {
        try {
            TurnTimeout::dispatch($matchId, $turn)->delay($deadline)->afterCommit();
        } catch (\Throwable $e) {
            report($e);
        }
    }

    /** Milisegundos que quedan del turno (0 si ya venció) o null si la partida no tiene plazo (contra la IA o terminada). */
    public function remainingMs(GameMatch $match): ?int
    {
        if ($match->turn_ends_at === null || $match->status !== MatchStatus::Started) {
            return null;
        }

        return max(0, $match->turn_ends_at->getTimestampMs() - now()->getTimestampMs());
    }
}
