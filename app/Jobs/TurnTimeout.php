<?php

namespace App\Jobs;

use App\Services\TurnTimeouts;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Vence el plazo del turno `$turn` de una partida entre amigos (CAP18-F02-AC04, OT-010): se encola con retraso hasta el plazo.
 * Es idempotente: si el turno ya cambió, la partida terminó o aún no es la hora, no hace nada (`TurnTimeouts::expire`).
 */
class TurnTimeout implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public readonly int $matchId, public readonly int $turn) {}

    /** @return array<int, int> segundos entre reintentos si el motor falla */
    public function backoff(): array
    {
        return [2, 5];
    }

    public function handle(TurnTimeouts $timeouts): void
    {
        $timeouts->expire($this->matchId, $this->turn);
    }
}
