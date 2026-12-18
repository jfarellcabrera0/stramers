<?php

namespace App\Services;

use App\Models\User;

/** Cifras del cartel del perfil (v0.6/33): partidas, victorias, porcentaje y racha. Solo partidas válidas (CAP11-F01-AC12). */
class PlayerStats
{
    /** @return array{played: int, wins: int, win_rate: int, streak: int} */
    public function for(User $user): array
    {
        $results = $user->matches()->valid()->whereNotNull('result')->orderByDesc('id')->pluck('result');
        $played = $results->count();
        $wins = $results->filter(fn ($r) => $r === 'win')->count();
        // Racha actual: victorias seguidas hasta la última partida; un empate o una derrota la cortan.
        $streak = $results->takeWhile(fn ($r) => $r === 'win')->count();

        return [
            'played' => $played,
            'wins' => $wins,
            'win_rate' => $played > 0 ? (int) round($wins * 100 / $played) : 0,
            'streak' => $streak,
        ];
    }
}
