<?php

namespace App\Services;

use App\Enums\MatchStatus;
use App\Events\MatchAdvanced;
use App\Models\GameMatch;

/**
 * Cierra una partida entre amigos por abandono (CAP18-F02-AC06, GAP-056). Sin monedas, XP ni logros (ADR-0008, decisión 7):
 * no pasa por `Progression`. Es idempotente y concurrente con la acción del jugador y con el tiempo de turno (v0.3/08): el
 * cierre es un UPDATE condicional a `seq` y a que siga en curso, así que solo uno de los caminos cierra la partida.
 */
class MatchForfeit
{
    private const MAX_TURNS = 200;

    public function __construct(private readonly MatchEngine $engine) {}

    /**
     * Pierde `$channel` si ha seguido ausente en la misma ausencia (`$awaySince`, marca de tiempo) y la gracia ha vencido.
     */
    public function forfeitIfDue(GameMatch $match, int $channel, int $awaySince): bool
    {
        $grace = (int) config('stramers.disconnect_grace_seconds');
        if (now()->getTimestamp() < $awaySince + $grace) {
            return false;
        }

        return $this->forfeit($match, $channel, ['away_channel' => $channel, 'away_since' => date('Y-m-d H:i:s', $awaySince)]);
    }

    /**
     * Cierra la partida con la derrota de `$loser`. `$where` añade condiciones al UPDATE (p. ej. seguir ausente): si ya no se
     * cumplen, o la partida cambió o terminó mientras tanto, no hace nada y devuelve false.
     *
     * @param  array<string, mixed>  $where
     */
    public function forfeit(GameMatch $match, int $loser, array $where = []): bool
    {
        $match = GameMatch::findOrFail($match->id);
        if ($match->status !== MatchStatus::Started || ! $match->isFriend() || $match->last_response === null) {
            return false;
        }

        $winner = 1 - $loser;
        $result = $this->engine->forfeit($match->catalog_snapshot, $match->state, $loser);
        if (isset($result['error'])) {
            return false;
        }
        $seq = $match->seq + 1;
        $response = MatchResponse::friend($seq, $result, $winner);

        $saved = GameMatch::query()
            ->whereKey($match->id)
            ->where('seq', $match->seq)
            ->where('status', MatchStatus::Started->value)
            ->where($where)
            ->update([
                'seq' => $seq,
                'state' => json_encode($result['state']),
                'last_response' => json_encode($response),
                'status' => MatchStatus::Finished->value,
                'result' => $result['state']['over'], // el del canal 0, como el resto de partidas entre amigos
                'turns' => min($result['view']['turn'], self::MAX_TURNS),
                'finished_at' => now(),
            ]);
        if ($saved === 0) {
            return false;
        }

        $this->notifyWinner($match, $seq, $response, $winner);

        return true;
    }

    /**
     * Avisa a quien se queda con lo que ve del cierre (como cualquier acción, GAP-050). El destinatario lo decide el servidor.
     * Quien abandona lo ve al volver (`GET /partidas/{match}`).
     *
     * @param  array<string, mixed>  $response
     */
    private function notifyWinner(GameMatch $match, int $seq, array $response, int $winner): void
    {
        $side = $response['channels'][$winner];
        $toId = $winner === 0 ? $match->user_id : $match->opponent_id;
        if ($toId === null) { // cuenta borrada (GAP-061): nadie a quien avisar
            return;
        }

        try {
            MatchAdvanced::dispatch($toId, $match->id, $seq, [['events' => $side['events'], 'view' => $side['view']]], $side['legalActions']);
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
