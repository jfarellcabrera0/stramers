<?php

namespace App\Services;

use App\Enums\MatchMode;
use App\Enums\MatchStatus;
use App\Models\GameMatch;
use App\Models\User;

/**
 * Estado del tutorial del jugador (v0.4/08, CAP22-F01-AC01 y AC03): `users.tutorial_status` es `pending`, `skipped` o `completed`
 * y solo lo escribe el servidor. Saltar abandona la partida de tutorial en curso (sin resultado ni recompensa) y no toca ninguna otra.
 */
class TutorialOffer
{
    public function __construct(private readonly MatchLifecycle $lifecycle) {}

    /** Inicio ofrece el tutorial a quien no lo ha completado ni saltado, salvo con otra partida en curso (GAP-082). */
    public function shouldOffer(User $user): bool
    {
        if ($user->tutorial_status !== 'pending') {
            return false;
        }

        $current = $this->lifecycle->current($user);

        return $current === null || $current->isTutorial();
    }

    /** Abandona la partida de tutorial `started` del jugador. Devuelve cuántas. */
    public function abandonCurrent(User $user): int
    {
        return GameMatch::query()
            ->where('user_id', $user->id)
            ->where('mode', MatchMode::Tutorial->value)
            ->where('status', MatchStatus::Started->value)
            ->update(['status' => MatchStatus::Abandoned->value]);
    }

    /** Saltar: abandona el tutorial en curso y lo marca saltado, salvo que ya lo hubiera completado (GAP-082). */
    public function skip(User $user): void
    {
        $this->abandonCurrent($user);

        User::whereKey($user->id)->where('tutorial_status', 'pending')->update(['tutorial_status' => 'skipped']);
    }
}
