<?php

namespace App\Enums;

/** Modo de una partida (ADR-0008): contra la IA, entre amigos o el tutorial. Solo la partida contra la IA (`single`) da monedas, experiencia y logros y cuenta en el historial. */
enum MatchMode: string
{
    case Single = 'single';
    case Friend = 'friend';
    /** Partida guiada (v0.4/07): mazos y semilla fijos, sin recompensas ni historial. */
    case Tutorial = 'tutorial';
}
