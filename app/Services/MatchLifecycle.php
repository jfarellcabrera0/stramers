<?php

namespace App\Services;

use App\Enums\MatchStatus;
use App\Models\GameMatch;
use App\Models\User;

/**
 * Ciclo de vida de la partida en curso (OT-007, CAP11-F01-AC05 y AC10): una sola `started` por jugador, que se retoma,
 * y caducidad a las 24 horas desde su inicio (ADR-0006, decisión 7). Una partida abandonada no tiene resultado ni
 * recompensas: solo cambia de estado.
 */
class MatchLifecycle
{
    public const MAX_AGE_HOURS = 24;

    /** La partida en curso del jugador: `started`, con estado de servidor y con menos de 24 horas. */
    public function current(User $user): ?GameMatch
    {
        return $user->matches()
            ->where('status', MatchStatus::Started->value)
            ->whereNotNull('last_response')
            ->where('created_at', '>', now()->subHours(self::MAX_AGE_HOURS))
            ->latest('id')
            ->first();
    }

    /**
     * Si la partida es `started` y lleva 24 horas o más, la marca `abandoned` sin esperar a la tarea programada.
     * Devuelve true si está (o queda) abandonada por caducidad. No retoma ni termina una caducada (A1).
     */
    public function abandonIfStale(GameMatch $match): bool
    {
        if ($match->status !== MatchStatus::Started || $match->created_at->gt(now()->subHours(self::MAX_AGE_HOURS))) {
            return false;
        }

        GameMatch::whereKey($match->id)->where('status', MatchStatus::Started->value)->update(['status' => MatchStatus::Abandoned->value]);
        $match->status = MatchStatus::Abandoned;

        return true;
    }

    /** Pasa a `abandoned` las `started` de más de 24 horas (de un jugador, o de todos). Devuelve cuántas. */
    public function abandonStale(?User $user = null): int
    {
        return GameMatch::query()
            ->when($user, fn ($query) => $query->where('user_id', $user->id))
            ->where('status', MatchStatus::Started->value)
            ->where('created_at', '<=', now()->subHours(self::MAX_AGE_HOURS))
            ->update(['status' => MatchStatus::Abandoned->value]);
    }
}
