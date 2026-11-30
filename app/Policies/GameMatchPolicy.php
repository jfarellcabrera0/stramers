<?php

namespace App\Policies;

use App\Models\GameMatch;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/** Una partida solo la ve y la juega su dueño; para cualquier otro jugador responde 404. */
class GameMatchPolicy
{
    public function play(User $user, GameMatch $match): Response
    {
        return $user->id === $match->user_id ? Response::allow() : Response::denyAsNotFound();
    }
}
