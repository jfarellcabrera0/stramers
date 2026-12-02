<?php

namespace App\Services;

use App\Events\MatchAdvanced;
use App\Models\GameMatch;
use Carbon\CarbonInterface;

/**
 * Difunde por websocket lo que ve cada jugador de una partida entre amigos tras avanzar (CAP18-F02-AC02, GAP-050): su
 * `MatchResponse` ya filtrado por el motor, en un solo paso. El destinatario lo decide el servidor. Lo comparten la acción del
 * jugador (`MatchService::act`, que avisa al rival) y el tiempo de turno (`TurnTimeouts`, que avisa a los dos). La partida no
 * depende del websocket: si publicar falla, sigue por HTTP y el cliente se resincroniza (GAP-050, GAP-053).
 */
class RivalNotifier
{
    /**
     * Avisa al rival de quien actuó (`$actor`): lo que ve él de la acción.
     *
     * @param  array<string, mixed>  $response  `MatchResponse::friend`
     */
    public function rival(GameMatch $match, int $seq, array $response, int $actor, ?CarbonInterface $turnEndsAt): void
    {
        $this->channel($match, $seq, $response, 1 - $actor, $turnEndsAt);
    }

    /**
     * Avisa al jugador del canal `$to` con lo que ve su canal en `$response`.
     *
     * @param  array<string, mixed>  $response  `MatchResponse::friend`
     */
    public function channel(GameMatch $match, int $seq, array $response, int $to, ?CarbonInterface $turnEndsAt): void
    {
        $view = $response['channels'][$to];
        $toId = $to === 0 ? $match->user_id : $match->opponent_id;
        if ($toId === null) { // cuenta borrada (GAP-061): nadie a quien avisar
            return;
        }

        try {
            MatchAdvanced::dispatch($toId, $match->id, $seq, [['events' => $view['events'], 'view' => $view['view']]], $view['legalActions'], $turnEndsAt?->getTimestampMs());
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
