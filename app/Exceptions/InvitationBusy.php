<?php

namespace App\Exceptions;

use RuntimeException;

/** Algo cambió o está ocupado mientras se aceptaba (cerrojo, mazo cambiado, semilla repetida): no se guardó nada y se puede reintentar. Responde 423. */
class InvitationBusy extends RuntimeException {}
