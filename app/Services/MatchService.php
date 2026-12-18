<?php

namespace App\Services;

use App\Enums\Difficulty;
use App\Enums\MatchStatus;
use App\Models\Card;
use App\Models\Deck;
use App\Models\GameMatch;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Inicia partidas y aplica acciones (ADR-0006) con concurrencia optimista: lee la partida, ejecuta el motor sin
 * transacción abierta y guarda con un UPDATE condicional a `seq`; si otra petición se adelantó, responde 409.
 * Si el motor falla no se guarda nada y la partida no cambia.
 */
class MatchService
{
    private const MAX_TURNS = 200;

    private const SEED_ATTEMPTS = 5;

    public function __construct(
        private readonly MatchEngine $engine,
        private readonly SeedGenerator $seeds,
        private readonly MatchLifecycle $lifecycle,
        private readonly Progression $progression,
        private readonly MatchAchievements $matchAchievements,
        private readonly TurnDeadline $deadlines,
        private readonly TurnTimeouts $timeouts,
        private readonly RivalNotifier $notifier,
        private readonly TutorialReward $tutorialReward,
    ) {}

    /**
     * Crea la partida con la semilla del servidor, el mazo y una instantánea del catálogo (CAP11-F01-AC01).
     * El motor se ejecuta fuera de cualquier transacción. Si la semilla ya la usa otra partida del jugador, prueba otra.
     */
    public function start(User $user, Deck $deck, Difficulty $difficulty = Difficulty::Normal): GameMatch
    {
        $snapshot = $this->snapshot();
        $slugs = $this->slugsOf($deck);

        for ($attempt = 1; ; $attempt++) {
            $seed = $this->seeds->next();
            $result = $this->engine->create($snapshot, $slugs, $difficulty->value, $seed);

            $match = new GameMatch;
            $match->user_id = $user->id;
            $match->deck_id = $deck->id;
            $match->status = MatchStatus::Started;
            $match->difficulty = $difficulty->value;
            $match->seed = $seed;
            $match->catalog_snapshot = $snapshot;
            $match->state = $result['state'];
            $match->seq = 0;
            $match->last_response = MatchResponse::build(0, $result);

            try {
                // En transacción (GAP-037): en Postgres una violación de unicidad aborta la transacción en curso;
                // con la propia (o su punto de guardado dentro de otra) el reintento con otra semilla sigue funcionando.
                DB::transaction(function () use ($match, $user, $difficulty) {
                    $match->save();
                    // La última dificultad usada es la que el menú propone la próxima vez (CAP12-F01-AC01). Si la petición
                    // no la traía, `$difficulty` ya es la última usada, así que no se sobrescribe con otra (GAP-023).
                    $user->forceFill(['last_difficulty' => $difficulty->value])->save();
                });
            } catch (UniqueConstraintViolationException $e) { // único (user_id, seed)
                if ($attempt >= self::SEED_ATTEMPTS) {
                    throw $e;
                }

                continue;
            }

            return $match;
        }
    }

    /** @return array<int, array<string, mixed>> */
    public function snapshot(): array
    {
        return Card::orderBy('id')->get()
            ->map(fn (Card $card) => collect($card->toCatalogArray())->except(['obtainable', 'image_url'])->all())
            ->values()->all();
    }

    /** @return array<int, string> */
    public function slugsOf(Deck $deck): array
    {
        return $deck->cards()->orderBy('cards.id')->get()
            ->flatMap(fn ($card) => array_fill(0, (int) $card->pivot->copies, $card->slug))
            ->values()->all();
    }

    /**
     * Aplica la acción del jugador (jugar, atacar o pasar turno) y, si pasa el turno, el turno de la IA (CAP11-F01-AC08, AC09).
     * Node corre sin transacción abierta; el guardado es un UPDATE condicional a `seq`, así que dos envíos
     * a la vez no aplican la misma acción dos veces: la petición que pierde la carrera recibe la respuesta de la ganadora
     * (200 si guardó su mismo seq, 409 si guardó otro). La idempotencia es por seq, no por acción (GAP-020).
     *
     * `$channel` es el canal del jugador que envía la acción (0 en la partida contra la IA). En una partida entre amigos
     * solo se acepta de quien tiene el turno: si no, 409 `not_your_turn` y la partida no cambia (CAP18-F02-AC03).
     *
     * @param  array<string, mixed>  $action
     * @return array{0: int, 1: array<string, mixed>} código HTTP y cuerpo
     */
    public function act(GameMatch $match, int $seq, array $action, int $channel = 0): array
    {
        $match = GameMatch::findOrFail($match->id);

        if ($match->last_response === null) { // partida de v0.1: no tiene estado de servidor
            return [409, ['error' => 'match_not_active']];
        }
        if ($this->lifecycle->abandonIfStale($match)) { // caducada y aún sin marcar: no se juega (CAP11-F01-AC05)
            return [409, ['error' => 'match_not_active']];
        }
        $last = MatchResponse::forChannel($match->last_response, $channel);
        // Reintento de la última acción: misma respuesta, sin aplicar nada (CAP11-F01-AC11). En las de amigos, solo de quien actuó.
        if ($seq === $match->seq && (! $match->isFriend() || $match->last_response['actor'] === $channel)) {
            return [200, $last];
        }
        // Con el plazo del turno vencido (y el trabajo aún sin ejecutar) la acción no se acepta: se pasa el turno ahora, en esta
        // misma petición, y se responde con el estado nuevo. Así actuar tarde no esquiva el contador de turnos agotados (GAP-053).
        if ($match->isFriend() && $match->status === MatchStatus::Started && $match->turn_ends_at !== null && $match->turn_ends_at->lte(now())) {
            $this->timeouts->expire($match->id);
            $match = GameMatch::findOrFail($match->id);

            return [409, ['error' => 'turn_expired'] + MatchResponse::forChannel($match->last_response, $channel)];
        }
        if ($match->isFriend() && $match->status === MatchStatus::Started && ($last['view']['cur'] ?? null) !== $channel) {
            return [409, ['error' => 'not_your_turn'] + $last];
        }
        if ($match->status !== MatchStatus::Started || $seq !== $match->seq + 1) {
            return [409, $last];
        }

        // Primera barrera, sin arrancar Node: solo se aplica lo que el servidor ofreció como legal en su última respuesta.
        // La segunda es la de `cli.js`, que repite la comprobación sobre el estado.
        if (! $this->isOffered($action, $last['legalActions'] ?? [])) {
            return [422, $this->illegal('illegal_action')];
        }

        $result = $match->isFriend()
            ? $this->engine->actAs($match->catalog_snapshot, $match->state, $action, $channel)
            : $this->engine->act($match->catalog_snapshot, $match->state, $action, $match->difficulty);
        if (($result['error'] ?? null) === 'not_your_turn') { // el estado guardado ya no es el de la respuesta que vio el jugador
            return [409, ['error' => 'not_your_turn'] + $last];
        }
        if (isset($result['error'])) {
            return [422, $this->illegal($result['error'])];
        }

        $response = $match->isFriend() ? MatchResponse::friend($seq, $result, $channel) : MatchResponse::build($seq, $result);
        $values = [
            'seq' => $seq,
            'state' => json_encode($result['state']),
            'last_response' => json_encode($response),
        ];
        $newTurn = false;
        $deadline = $match->turn_ends_at; // el plazo del turno en curso no cambia por jugar dentro de él
        if ($match->isFriend()) {
            // Quien actúa tiene el contador de turnos agotados a cero (CAP18-F02-AC05, GAP-053).
            $values["timeouts_{$channel}"] = 0;
            if ($result['over'] !== null) {
                $deadline = null;
            } elseif ($result['state']['turn'] !== $match->state['turn'] || $deadline === null) { // empieza un turno: plazo nuevo
                $deadline = $this->deadlines->newDeadline();
                $newTurn = true;
            }
            $values['turn_ends_at'] = $deadline;
        }
        if ($result['over'] !== null) {
            $values += [
                'status' => MatchStatus::Finished->value,
                // En las de amigos, el resultado guardado es siempre el del canal 0 (el de `state.over`), mire quien mire.
                'result' => $match->isFriend() ? $result['state']['over'] : $result['over'],
                'turns' => min($result['view']['turn'], self::MAX_TURNS),
                'stats' => json_encode($result['stats'] ?? null),
                'finished_at' => now(),
            ];
        }

        // El tutorial termina cuando el motor dice que ha hecho todos los pasos (no hay `over`): se cierra sin resultado ni recompensas (CAP22-F01-AC07).
        if ($match->isTutorial() && ($result['tutorial']['done'] ?? false) && $result['over'] === null) {
            $values += ['status' => MatchStatus::Finished->value, 'turns' => min($result['view']['turn'], self::MAX_TURNS), 'finished_at' => now()];
        }

        // Fin del tutorial: el cierre de la partida y el sobre gratis (una sola vez por cuenta) van en la misma transacción (GAP-084).
        $tutorialDone = $match->isTutorial() && ($result['tutorial']['done'] ?? false) && $match->user_id !== null;

        // Sin fin de partida, UPDATE condicional a secas. Con fin, el UPDATE y la recompensa van en la misma transacción
        // y solo cobra quien gana el UPDATE (GAP-016, GAP-022): la petición que pierde la carrera no cobra.
        if ($tutorialDone) {
            $saved = DB::transaction(function () use ($match, $values, &$response) {
                // Mismo orden de bloqueos que el fin de una partida: primero la fila del jugador, luego la partida.
                User::query()->whereKey($match->user_id)->lockForUpdate()->value('id');

                $saved = $this->conditionalUpdate($match, $values);
                if ($saved === 1) {
                    $pack = $this->tutorialReward->complete(User::findOrFail($match->user_id));
                    if ($pack !== null) { // solo en esta respuesta, nunca antes; el reintento del último seq devuelve el mismo sobre
                        $response['tutorialPack'] = $pack;
                        GameMatch::whereKey($match->id)->update(['last_response' => json_encode($response)]);
                    }
                }

                return $saved;
            });
        } elseif ($result['over'] === null || ! $match->givesRewards()) { // las de amigos y el tutorial no dan recompensas (ADR-0008, CAP22-F01-AC07)
            $saved = $this->conditionalUpdate($match, $values);
        } else {
            $saved = DB::transaction(function () use ($match, $values, &$response) {
                // Primera sentencia: bloquear al jugador, antes de cualquier lectura de la partida. Así, con REPEATABLE READ
                // (InnoDB) la instantánea de la transacción se fija con el bloqueo ya tomado y el recuento del tope diario ve
                // el fin de otra partida del mismo jugador. Orden de bloqueos jugador -> partida, como Wallet y PackOpener (GAP-022).
                User::query()->whereKey($match->user_id)->lockForUpdate()->value('id');

                $saved = $this->conditionalUpdate($match, $values);
                if ($saved === 1) {
                    $reward = $this->progression->rewardMatch(GameMatch::findOrFail($match->id));
                    // Misma transacción y mismo orden de bloqueos que las monedas y la XP; sin captura: si falla, el fin se deshace (GAP-029).
                    $response['achievements'] = $this->matchAchievements->evaluate(User::findOrFail($match->user_id), GameMatch::findOrFail($match->id));
                    $response['xp'] = $reward['xp'];
                    $response['levelUp'] = $reward['levelUp'];
                    $response['reward'] = ['coins' => $reward['coins'], 'dailyCapReached' => $reward['dailyCapReached'], 'pack' => $reward['pack']];
                    // Pantalla de resultado (CAP23, GAP-095): cifras de la partida y barra de nivel con la XP ya sumada.
                    $stats = $values['stats'] === null ? [] : (json_decode($values['stats'], true) ?? []);
                    $response['summary'] = [
                        'turns' => $values['turns'],
                        'cardsPlayed' => count($stats['cardsPlayed'] ?? []),
                        'damage' => (int) ($stats['damageDealt'] ?? 0),
                        'topDamageSource' => $stats['topDamageSource'] ?? null,
                    ];
                    $response['progress'] = $this->progression->progressFor((int) User::findOrFail($match->user_id)->xp);
                    // El reintento del último seq devuelve también la recompensa.
                    GameMatch::whereKey($match->id)->update(['last_response' => json_encode($response)]);
                }

                return $saved;
            });
        }

        if ($saved === 0) { // otra petición se adelantó
            $current = GameMatch::findOrFail($match->id);
            $body = $current->last_response === null ? ['error' => 'match_not_active'] : MatchResponse::forChannel($current->last_response, $channel);

            // Si la ganadora guardó este mismo seq, es un reintento simultáneo: recibe la misma respuesta (AC11).
            return [$current->seq === $seq ? 200 : 409, $body];
        }

        // Tutorial terminado: queda completado en el servidor, y deja de ofrecerse (CAP22-F01-AC01). Solo gana quien cierra la partida.
        if ($match->isTutorial() && ($result['tutorial']['done'] ?? false)) {
            User::whereKey($match->user_id)->update(['tutorial_status' => 'completed']);
        }

        if ($match->isFriend()) {
            // Difunde al rival lo que ve de la acción (CAP18-F02-AC02, GAP-050) y, si empieza un turno, programa su vencimiento.
            $this->notifier->rival($match, $seq, $response, $channel, $deadline);
            if ($newTurn) {
                $this->deadlines->schedule($match->id, $result['state']['turn'], $deadline);
            }
        }

        return [200, MatchResponse::forChannel($response, $channel)];
    }

    /**
     * UPDATE condicional a `seq` y a que siga en curso: devuelve las filas afectadas (0 = otra petición se adelantó).
     *
     * @param  array<string, mixed>  $values
     */
    private function conditionalUpdate(GameMatch $match, array $values): int
    {
        return GameMatch::query()
            ->whereKey($match->id)
            ->where('seq', $match->seq)
            ->where('status', MatchStatus::Started->value)
            ->update($values);
    }

    /**
     * @param  array<string, mixed>  $action
     * @param  array<int, array<string, mixed>>  $legalActions
     */
    private function isOffered(array $action, array $legalActions): bool
    {
        ksort($action);
        foreach ($legalActions as $legal) {
            ksort($legal);
            if ($legal === $action) {
                return true;
            }
        }

        return false;
    }

    /** @return array<string, mixed> cuerpo de un 422 con la forma de un error de validación */
    private function illegal(string $code): array
    {
        return [
            'error' => $code,
            'message' => 'La acción no es legal ahora mismo.',
            'errors' => ['action' => ['La acción no es legal ahora mismo.']],
        ];
    }
}
