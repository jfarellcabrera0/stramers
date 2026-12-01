<?php

namespace Tests\Feature\Match\Concerns;

use App\Models\GameMatch;
use App\Models\User;
use App\Services\FriendMatchStarter;

/** Ayudas de los tests de presencia y desconexión (v0.3/09): partida entre amigos y latido. Se usa junto a `BuildsMatchTables` y `BuildsInvitations`. */
trait BuildsPresence
{
    /** @return array{0: GameMatch, 1: User, 2: User} la partida, el canal 0 (anfitrión) y el canal 1 (invitado) */
    private function friendMatch(): array
    {
        [$a, $b] = [$this->player(), $this->player()];
        $match = app(FriendMatchStarter::class)->start($a, $a->selectedDeck, $b, $b->selectedDeck, $this->invitationBetween($a, $b))->fresh();

        return [$match, $a, $b];
    }

    private function beat(User $user, GameMatch $match)
    {
        return $this->actingAs($user)->postJson("/partidas/{$match->id}/latido");
    }

    private function sweep(): void
    {
        $this->artisan('matches:check-presence')->assertSuccessful();
    }
}
