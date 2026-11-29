<?php

namespace App\Policies;

use App\Models\FriendRequest;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Solo el destinatario de una solicitud puede aceptarla o rechazarla. Para cualquier otro (incluido quien la
 * envió) responde 404, para no revelar que la solicitud existe.
 */
class FriendRequestPolicy
{
    public function respond(User $user, FriendRequest $request): Response
    {
        return $user->id === $request->recipient_id ? Response::allow() : Response::denyAsNotFound();
    }
}
