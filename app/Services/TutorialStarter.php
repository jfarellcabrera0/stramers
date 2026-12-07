<?php

namespace App\Services;

use App\Enums\MatchMode;
use App\Enums\MatchStatus;
use App\Models\GameMatch;
use App\Models\User;

/**
 * Crea la partida de tutorial (v0.4/07, CAP22-F01-AC02): `mode=tutorial`, mazos y semilla fijos de `config('stramers.tutorial')`, IA Normal,
 * sin mazo del jugador (`deck_id` nulo: el mazo es el del tutorial, no uno suyo) y sin tocar su última dificultad.
 *
 * La columna `seed` es la que garantiza una partida distinta por (jugador, semilla): la del tutorial guarda una semilla propia de la partida
 * (así se puede repetir, v0.4/08) y la fija solo la usa el motor, dentro de `state` (GAP-079).
 */
class TutorialStarter
{
    public function __construct(
        private readonly MatchEngine $engine,
        private readonly MatchService $matches,
        private readonly SeedGenerator $seeds,
    ) {}

    public function start(User $user): GameMatch
    {
        $snapshot = $this->matches->snapshot();
        $result = $this->engine->createTutorial($snapshot, config('stramers.tutorial.player_deck'), config('stramers.tutorial.ai_deck'), config('stramers.tutorial.seed'));

        $match = new GameMatch;
        $match->user_id = $user->id;
        $match->deck_id = null;
        $match->mode = MatchMode::Tutorial;
        $match->status = MatchStatus::Started;
        $match->difficulty = 'normal';
        $match->seed = $this->seeds->next();
        $match->catalog_snapshot = $snapshot;
        $match->state = $result['state'];
        $match->seq = 0;
        $match->last_response = MatchResponse::build(0, $result);
        $match->save();

        return $match;
    }
}
