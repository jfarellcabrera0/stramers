<?php

namespace App\Enums;

/** Estado de una partida (ADR-0006). Solo `finished` es una partida válida y cuenta para victorias y recompensas. */
enum MatchStatus: string
{
    case Started = 'started';
    case Finished = 'finished';
    case Abandoned = 'abandoned';
}
