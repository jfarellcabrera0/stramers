<?php

namespace App\Enums;

/** Estado de una invitación a una partida entre amigos (ADR-0008). Esta unidad solo crea `pending`; v0.3/05 añade los demás. */
enum InvitationStatus: string
{
    case Pending = 'pending';
}
