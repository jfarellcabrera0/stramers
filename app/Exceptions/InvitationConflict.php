<?php

namespace App\Exceptions;

use RuntimeException;

/** La invitación ya no se puede responder o la acción no procede ahora (resuelta, caducada, ya hay partida...). El mensaje es para el jugador; responde 409. */
class InvitationConflict extends RuntimeException {}
