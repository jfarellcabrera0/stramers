<?php

namespace App\Services;

use App\Enums\MatchMode;
use App\Enums\MatchStatus;
use App\Models\GameMatch;

/**
 * Vence el plazo de un turno en una partida entre amigos (CAP18-F02-AC04 y AC05, OT-010, GAP-053). Lo llaman el trabajo
 * `TurnTimeout` (a la hora exacta) y la barrida `matches:expire-turns` (por si el trabajo se perdió): los dos pasan por aquí.
 *
 * Es idempotente y no pisa a quien actúa: lee la partida, corre el motor sin transacción y guarda con un UPDATE condicional a
 * `seq` y a `started`, como `MatchService::act` (ADR-0006). Si el jugador se adelantó, el UPDATE no afecta a ninguna fila y se
 * vuelve a mirar: si cambió el turno, ya no hay nada que vencer; si solo jugó una carta en el mismo turno, el plazo sigue
 * vencido y se pasa el turno con el estado nuevo.
 */
class TurnTimeouts
{
    private const ATTEMPTS = 3;

    private const MAX_TURNS = 200;

    public function __construct(
        private readonly MatchEngine $engine,
        private readonly TurnDeadline $deadlines,
        private readonly RivalNotifier $notifier,
        private readonly MatchForfeit $forfeits,
    ) {}

    /** Pasa el turno `$turn` (el actual si es null) si su plazo ya venció. No hace nada si ya cambió, terminó o aún no es la hora. */
    public function expire(int $matchId, ?int $turn = null): void
    {
        for ($attempt = 0; $attempt < self::ATTEMPTS; $attempt++) {
            $match = GameMatch::find($matchId);
            if ($match === null || $match->mode !== MatchMode::Friend || $match->status !== MatchStatus::Started || $match->last_response === null
                || $match->turn_ends_at === null || $match->turn_ends_at->gt(now())
                || ($turn !== null && $match->state['turn'] !== $turn)) {
                return;
            }
            if ($this->apply($match)) {
                return;
            }
        }
    }

    /** Las partidas con el plazo vencido. Devuelve cuántas ha pasado. */
    public function sweep(): int
    {
        $passed = 0;
        $ids = GameMatch::query()->where('mode', MatchMode::Friend->value)->where('status', MatchStatus::Started->value)
            ->whereNotNull('turn_ends_at')->where('turn_ends_at', '<=', now())->pluck('id');
        foreach ($ids as $id) {
            try {
                $before = GameMatch::whereKey($id)->value('seq');
                $this->expire($id);
                $passed += GameMatch::whereKey($id)->value('seq') !== $before ? 1 : 0;
            } catch (\Throwable $e) {
                report($e); // una partida con el motor caído no frena las demás
            }
        }

        return $passed;
    }

    /**
     * Pierde por abandono `$loser` al agotar `$count` turnos seguidos. La condición `timeouts_N = count - 1` hace que, si el jugador
     * actuó entretanto (contador a 0), el cierre no se aplique. `MatchForfeit` avisa al ganador; aquí se avisa también a quien
     * pierde, por si sigue en la página, y se limpia el plazo.
     *
     * @return bool false si no se cerró (hay que volver a mirar)
     */
    private function forfeit(GameMatch $match, int $loser, int $count): bool
    {
        if (! $this->forfeits->forfeit($match, $loser, ["timeouts_{$loser}" => $count - 1])) {
            return false;
        }
        GameMatch::whereKey($match->id)->update(['turn_ends_at' => null, "timeouts_{$loser}" => $count]);
        $closed = GameMatch::findOrFail($match->id);
        $this->notifier->channel($closed, $closed->seq, $closed->last_response, $loser, null);

        return true;
    }

    /** @return bool false si otra petición se adelantó (hay que volver a mirar) */
    private function apply(GameMatch $match): bool
    {
        $channel = (int) $match->state['cur'];
        $seq = $match->seq + 1;
        $count = $match->{"timeouts_{$channel}"} + 1;

        // El tercer turno agotado seguido es un abandono (CAP18-F02-AC05): lo cierra `MatchForfeit` (v0.3/09), que comparte con la
        // desconexión el cierre idempotente, sin monedas, XP ni logros. Cierra con UPDATE condicional a `seq`: si el jugador se adelantó, no cierra.
        if ($count >= max(1, (int) config('stramers.turn_timeouts_to_forfeit'))) {
            return $this->forfeit($match, $channel, $count);
        }

        $result = $this->engine->actAs($match->catalog_snapshot, $match->state, ['type' => 'endTurn'], $channel);
        if (isset($result['error'])) {
            // El estado no admite pasar turno (no debería ocurrir): se informa y se quita el plazo para que la barrida no llame
            // a Node cada minuto sin fin. La partida sigue; el siguiente cambio de turno por una acción fija un plazo nuevo (GAP-053).
            report(new \RuntimeException("El motor rechaza pasar el turno agotado de la partida {$match->id}: {$result['error']}"));
            GameMatch::whereKey($match->id)->where('seq', $match->seq)->update(['turn_ends_at' => null]);

            return true;
        }

        // `actor` nulo: ninguno de los dos jugadores «actuó», así que nadie recibe 200 al reintentar este `seq` (GAP-053).
        $response = ['actor' => null] + MatchResponse::friend($seq, $result, $channel);
        $values = [
            'seq' => $seq,
            'state' => json_encode($result['state']),
            'last_response' => json_encode($response),
            "timeouts_{$channel}" => $count,
        ];
        $deadline = null;
        if ($result['over'] !== null) {
            $values += [
                'status' => MatchStatus::Finished->value,
                'result' => $result['state']['over'], // el del canal 0, mire quien mire
                'turns' => min($result['view']['turn'], self::MAX_TURNS),
                'stats' => json_encode(null),
                'finished_at' => now(),
                'turn_ends_at' => null,
            ];
        } else {
            $deadline = $this->deadlines->newDeadline();
            $values['turn_ends_at'] = $deadline;
        }

        $saved = GameMatch::query()->whereKey($match->id)->where('seq', $match->seq)->where('status', MatchStatus::Started->value)->update($values);
        if ($saved === 0) {
            return false;
        }

        // A los dos: el rival ve lo que pasó y quien se agotó lo ve si sigue en la página (si no, lo recoge al volver).
        $this->notifier->channel($match, $seq, $response, 1 - $channel, $deadline);
        $this->notifier->channel($match, $seq, $response, $channel, $deadline);
        if ($deadline !== null) {
            $this->deadlines->schedule($match->id, $result['state']['turn'], $deadline);
        }

        return true;
    }
}
