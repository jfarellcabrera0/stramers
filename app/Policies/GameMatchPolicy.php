<?php

namespace App\Policies;

use App\Enums\MatchStatus;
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

    /**
     * Pedir la revancha: solo uno de los dos jugadores de SU partida entre amigos ya terminada. Para cualquier otro, o si la partida
     * está en curso, es contra la IA o está abandonada, no hay nada que repetir (404, igual que ver una partida ajena).
     */
    public function rematch(User $user, GameMatch $match): Response
    {
        return $match->isFriend() && $match->status === MatchStatus::Finished && $match->channelOf($user) !== null ? Response::allow() : Response::denyAsNotFound();
    }
}
