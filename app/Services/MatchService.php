<?php

namespace App\Services;

use App\Enums\MatchStatus;
use App\Models\Card;
use App\Models\Deck;
use App\Models\GameMatch;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Inicia partidas y aplica acciones (ADR-0006): bloquea la fila, comprueba `seq`, ejecuta el motor y guarda el estado.
 * Si el motor falla, la transacción se deshace y la partida no cambia.
 */
class MatchService
{
    /** Las dificultades llegan en v0.2/05; hasta entonces toda partida es normal. */
    private const DEFAULT_DIFFICULTY = 'normal';

    private const MAX_TURNS = 200;

    public function __construct(private readonly MatchEngine $engine) {}

    /** Crea la partida con la semilla del servidor, el mazo y una instantánea del catálogo (CAP11-F01-AC01). */
    public function start(User $user, Deck $deck): GameMatch
    {
        $snapshot = Card::orderBy('id')->get()
            ->map(fn (Card $card) => collect($card->toCatalogArray())->except(['obtainable', 'image_url'])->all())
            ->values()->all();
        $slugs = $deck->cards()->orderBy('cards.id')->pluck('slug')->values()->all();
        $seed = random_int(1, 2 ** 31 - 1);

        return DB::transaction(function () use ($user, $deck, $snapshot, $slugs, $seed) {
            $result = $this->engine->create($snapshot, $slugs, self::DEFAULT_DIFFICULTY, $seed);

            $match = new GameMatch;
            $match->user_id = $user->id;
            $match->deck_id = $deck->id;
            $match->status = MatchStatus::Started;
            $match->difficulty = self::DEFAULT_DIFFICULTY;
            $match->seed = $seed;
            $match->catalog_snapshot = $snapshot;
            $match->state = $result['state'];
            $match->seq = 0;
            $match->last_response = $this->response(0, $result);
            $match->save();

            return $match;
        });
    }

    /**
     * Aplica la acción del jugador y, si pasa el turno, el turno de la IA (CAP11-F01-AC09).
     *
     * @param  array<string, mixed>  $action
     * @return array{0: int, 1: array<string, mixed>} código HTTP y cuerpo
     */
    public function act(GameMatch $match, int $seq, array $action): array
    {
        return DB::transaction(function () use ($match, $seq, $action) {
            $match = GameMatch::query()->lockForUpdate()->findOrFail($match->id);

            if ($match->status !== MatchStatus::Started || $seq !== $match->seq + 1) {
                return [409, $match->last_response];
            }

            $result = $this->engine->act($match->catalog_snapshot, $match->state, $action, $match->difficulty);
            if (isset($result['error'])) {
                return [422, ['error' => $result['error']]];
            }

            $match->seq = $seq;
            $match->state = $result['state'];
            $match->last_response = $this->response($seq, $result);
            if ($result['over'] !== null) {
                $match->status = MatchStatus::Finished;
                $match->result = $result['over'];
                $match->turns = min($result['view']['turn'], self::MAX_TURNS);
                $match->finished_at = now();
            }
            $match->save();

            return [200, $match->last_response];
        });
    }

    /**
     * Lo que ve el navegador. Es el único lugar donde se decide qué sale de `result`.
     *
     * @param  array<string, mixed>  $result
     * @return array<string, mixed>
     */
    private function response(int $seq, array $result): array
    {
        return [
            'seq' => $seq,
            'events' => $result['events'],
            'view' => $result['view'],
            'legalActions' => $result['legalActions'],
            'over' => $result['over'],
        ];
    }
}
