<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Visibilidad del perfil público (OQ-016, resuelta): cualquier jugador con sesión que conozca el nick.
 * Si algún día se restringe, se deniega con 404 (`denyAsNotFound`) para no revelar si el nick existe (CAP15-F01-AC02).
 */
class ProfilePolicy
{
    public function view(User $viewer, User $player): Response
    {
        return Response::allow();
    }
}
