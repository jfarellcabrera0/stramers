<?php

namespace App\Policies;

use App\Models\Deck;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Un mazo solo lo ve, edita o borra su dueño. Para cualquier otro jugador responde 404 y no 403,
 * para no revelar que el mazo existe (CAP06-F02-AC04).
 */
class DeckPolicy
{
    public function view(User $user, Deck $deck): Response
    {
        return $this->owner($user, $deck);
    }

    public function update(User $user, Deck $deck): Response
    {
        return $this->owner($user, $deck);
    }

    public function delete(User $user, Deck $deck): Response
    {
        return $this->owner($user, $deck);
    }

    private function owner(User $user, Deck $deck): Response
    {
        return $user->id === $deck->user_id ? Response::allow() : Response::denyAsNotFound();
    }
}
