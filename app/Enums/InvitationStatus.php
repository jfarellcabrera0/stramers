<?php

namespace App\Enums;

/** Estado de una invitación a una partida entre amigos (ADR-0008). Esta unidad solo crea `pending`; el resto lo usa v0.3/05. */
enum InvitationStatus: string
{
    case Pending = 'pending';
    case Accepted = 'accepted';
    case Declined = 'declined';
    case Cancelled = 'cancelled';
    case Expired = 'expired';
}
