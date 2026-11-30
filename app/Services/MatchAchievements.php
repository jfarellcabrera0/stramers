<?php

namespace App\Services;

use App\Models\GameMatch;
use App\Models\User;

/**
 * Logros de partida (CAP14-F01-AC05): evalúa las condiciones sobre las estadísticas que el servidor acumuló durante la
 * partida (`matches.stats`, que salen del motor y nunca del navegador) y desbloquea con `Achievements::unlock`, que es
 * idempotente. Debe llamarse DENTRO de la transacción del fin, con el jugador ya bloqueado y solo si el UPDATE condicional
 * afectó a una fila (GAP-016, GAP-022): si el desbloqueo falla, el fin se deshace entero (GAP-029).
 */
class MatchAchievements
{
    public function __construct(private readonly Achievements $achievements) {}

    /**
     * Desbloquea los logros de partida que la partida terminada cumple y no estaban ya desbloqueados.
     *
     * @return list<array{slug: string, name: string, icon: string, reward: int}> los desbloqueados ahora, en el orden del catálogo
     */
    public function evaluate(User $user, GameMatch $match): array
    {
        $stats = $match->stats ?? [];
        $wins = null;
        $unlocked = [];

        foreach ($this->achievements->all() as $achievement) {
            $trigger = $achievement['trigger'];
            $met = match ($trigger['type']) {
                'wins' => $match->result === 'win' && ($wins ??= GameMatch::valid()->where('user_id', $user->id)->where('result', 'win')->count()) >= $trigger['count'],
                'win_on_difficulty' => $match->result === 'win' && $match->difficulty === $trigger['difficulty'],
                'record' => $trigger['card'] === 'grefg' && ($stats['grefgRecord'] ?? false) === true,
                'combo' => $trigger['card'] === 'illojuan' && ($stats['illoCombo'] ?? false) === true,
                'win_from_behind' => $match->result === 'win' && (int) ($stats['maxDeficitOvercome'] ?? 0) >= $trigger['deficit'],
                default => false, // los demás tipos los evalúa UnlockAchievements (v0.2/12)
            };

            if ($met && $this->achievements->unlock($user, $achievement['slug'])) {
                $unlocked[] = ['slug' => $achievement['slug'], 'name' => $achievement['name'], 'icon' => $achievement['icon'], 'reward' => $achievement['reward']];
            }
        }

        return $unlocked;
    }
}
