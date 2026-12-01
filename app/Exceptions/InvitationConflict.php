<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * La invitación no se puede responder ahora. Con `resolved` (por omisión) ya está resuelta o caducada y desaparece del aviso;
 * sin él sigue pendiente (por ejemplo, ya hay una partida en curso) y solo se explica el motivo. Responde 409.
 */
class InvitationConflict extends RuntimeException
{
    public function __construct(string $message, public readonly bool $resolved = true)
    {
        parent::__construct($message);
    }
}
