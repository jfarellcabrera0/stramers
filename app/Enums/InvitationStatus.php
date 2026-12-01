<?php

namespace App\Enums;

/**
 * Estado de una invitación a una partida entre amigos (ADR-0008). Sale de `pending` una sola vez, con un UPDATE condicional:
 * el invitado la acepta o la rechaza, quien invitó la cancela o pasa el tiempo (OQ-018) y caduca.
 */
enum InvitationStatus: string
{
    case Pending = 'pending';
    case Accepted = 'accepted';
    case Declined = 'declined';
    case Cancelled = 'cancelled';
    case Expired = 'expired';
}
