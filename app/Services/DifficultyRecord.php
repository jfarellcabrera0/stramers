<?php

namespace App\Services;

use App\Enums\Difficulty;
use App\Models\User;

/** Victorias y derrotas del jugador por dificultad (CAP12-F01-AC04). Solo cuentan las partidas válidas (CAP11-F01-AC12). */
class DifficultyRecord
{
    /** @return array<string, array{wins: int, losses: int}> una entrada por dificultad, también las que no ha jugado */
    public function for(User $user): array
    {
        $record = [];
        foreach (Difficulty::cases() as $difficulty) {
            $record[$difficulty->value] = ['wins' => 0, 'losses' => 0];
        }

        $rows = $user->matches()->valid()
            ->selectRaw("difficulty, coalesce(sum(case when result = 'win' then 1 else 0 end), 0) as wins, coalesce(sum(case when result = 'lose' then 1 else 0 end), 0) as losses")
            ->groupBy('difficulty')->get();
        foreach ($rows as $row) {
            if (isset($record[$row->difficulty])) {
                $record[$row->difficulty] = ['wins' => (int) $row->wins, 'losses' => (int) $row->losses];
            }
        }

        return $record;
    }

    /** La dificultad que el menú propone: la última que usó o Normal si nunca ha jugado (CAP12-F01-AC01). */
    public function suggested(User $user): string
    {
        return Difficulty::tryFrom((string) $user->last_difficulty)?->value ?? Difficulty::Normal->value;
    }
}
