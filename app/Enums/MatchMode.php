<?php

namespace App\Enums;

/** Modo de una partida (ADR-0008): contra la IA o entre amigos. Las de amigos no dan monedas, experiencia ni logros. */
enum MatchMode: string
{
    case Single = 'single';
    case Friend = 'friend';
}
