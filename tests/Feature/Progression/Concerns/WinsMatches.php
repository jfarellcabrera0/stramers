<?php

namespace Tests\Feature\Progression\Concerns;

use App\Enums\CoinReason;
use App\Models\CoinTransaction;
use App\Models\GameMatch;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Testing\TestResponse;

/** Ayudas de los tests de recompensa: ganar una partida por el servidor y consultar los movimientos `match_reward`. Requiere `BuildsMatchTables`. */
trait WinsMatches
{
    /** Respuesta del último ataque ganador de `win()`. */
    protected TestResponse $finish;

    /** Deja una partida a un ataque de ganar y la gana por el servidor. */
    protected function win(User $user, string $difficulty = 'normal'): GameMatch
    {
        $match = $this->start($user);
        GameMatch::whereKey($match->id)->update(['difficulty' => $difficulty]);
        $match = $this->setUpTable($match->fresh(), ['espectador'], 3, [$this->unit(901, 'xokas', 4, 4)], [], 3);
        $this->act($user, $match, 1, ['type' => 'play', 'handIndex' => 0, 'targets' => []])->assertOk();
        $this->finish = $this->act($user, $match, 2, ['type' => 'attack', 'attacker' => 901, 'target' => 'face'])->assertOk();

        return $match->fresh();
    }

    /** @return Builder<CoinTransaction> */
    protected function rewards(User $user): Builder
    {
        return CoinTransaction::where('user_id', $user->id)->where('reason', CoinReason::MatchReward->value);
    }
}
