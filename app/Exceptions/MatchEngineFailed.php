<?php

namespace App\Exceptions;

use RuntimeException;

/** El motor de combate falló o se pasó de tiempo (OT-007). La partida no cambia y el jugador puede reintentar. */
class MatchEngineFailed extends RuntimeException {}
