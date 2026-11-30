<?php

namespace App\Policies;

use App\Models\GameMatch;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/** Una partida solo la ven y la juegan sus jugadores (el dueño y, en las de amigos, el rival); para cualquier otro responde 404. */
class GameMatchPolicy
{
    public function play(User $user, GameMatch $match): Response
    {
        return $match->channelOf($user) !== null ? Response::allow() : Response::denyAsNotFound();
    }
}
