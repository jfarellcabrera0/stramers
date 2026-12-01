<?php

namespace Tests\Feature\Match\Concerns;

use App\Models\GameMatch;
use App\Models\MatchInvitation;
use App\Models\User;
use App\Services\FriendMatchStarter;
use App\Services\MatchEngine;

/** Partidas entre amigos armadas a mano y terminadas por la acción real (se usa junto a `BuildsMatchTables` y `BuildsInvitations`). */
trait BuildsFriendMatches
{
    /** @return array{0: GameMatch, 1: User, 2: User} partida en curso; el anfitrión es el canal 0 y el invitado el 1 */
    protected function friendMatch(): array
    {
        [$a, $b] = [$this->player(), $this->player()];
        $match = app(FriendMatchStarter::class)->start($a, $a->selectedDeck, $b, $b->selectedDeck, $this->invitationBetween($a, $b));

        MatchInvitation::query()->delete(); // la que arma la partida no es la de la revancha: los tests cuentan solo las nuevas

        return [$match->fresh(), $a, $b];
    }

    /** Termina la partida por la acción real de `$winnerChannel`: remata a los viewers del rival con un creador listo. */
    protected function finish(GameMatch $match, User $host, User $guest, int $winnerChannel): GameMatch
    {
        $state = $match->state;
        $state['nextUid'] = 1000;
        $state['cur'] = $winnerChannel;
        $state['channels'][$winnerChannel]['board'] = [$this->unit(901, 'streamer', 5, 5)];
        $state['channels'][1 - $winnerChannel]['board'] = [];
        $state['channels'][1 - $winnerChannel]['viewers'] = 3;
        $match->state = $state;
        $engine = app(MatchEngine::class);
        $match->last_response = ['seq' => 0, 'actor' => 0, 'channels' => [
            0 => ['seq' => 0, 'events' => [], 'over' => null] + $engine->view($match->catalog_snapshot, $state, 0),
            1 => ['seq' => 0, 'events' => [], 'over' => null] + $engine->view($match->catalog_snapshot, $state, 1),
        ]];
        $match->save();

        $this->act($winnerChannel === 0 ? $host : $guest, $match, 1, ['type' => 'attack', 'attacker' => 901, 'target' => 'face'])->assertOk();

        return $match->fresh();
    }

    /** @return array{0: GameMatch, 1: User, 2: User} partida terminada; gana el canal `$winner` */
    protected function finishedMatch(int $winner = 0): array
    {
        [$match, $a, $b] = $this->friendMatch();

        return [$this->finish($match, $a, $b, $winner), $a, $b];
    }
}
