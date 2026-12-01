<?php

namespace App\Jobs;

use App\Models\GameMatch;
use App\Services\MatchForfeit;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Derrota por abandono si el jugador no ha vuelto (CAP18-F02-AC06, ADR-0008). Se encola con el retraso de gracia al marcarlo
 * desconectado; al ejecutarse comprueba que sigue ausente en ESA misma ausencia (`$awaySince`) y que la gracia ha vencido.
 * Si volvió, o la partida terminó por otro camino, no hace nada. El barrido del programador cubre un trabajo perdido.
 */
class ForfeitIfAway implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly int $matchId, public readonly int $channel, public readonly int $awaySince) {}

    public function handle(MatchForfeit $forfeit): void
    {
        $match = GameMatch::find($this->matchId);
        if ($match !== null) {
            $forfeit->forfeitIfDue($match, $this->channel, $this->awaySince);
        }
    }
}
