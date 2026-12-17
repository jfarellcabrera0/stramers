<?php

namespace App\Services;

use App\Enums\MatchMode;
use App\Enums\MatchStatus;
use App\Models\GameMatch;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Qué hace cada amigo en la lista (v0.6/48, GAP-095): `playing` (con el turno de su partida en curso), `menu` (usó la web hace
 * menos de `presence.online_seconds`) o `offline` (con la hora de su última actividad, para el «hace cuánto»).
 * No se cuentan el tutorial ni las partidas contra la IA ya abandonadas: solo `started`.
 */
class FriendPresence
{
    public const PLAYING = 'playing';

    public const MENU = 'menu';

    public const OFFLINE = 'offline';

    /**
     * @param  Collection<int, User>  $users  con `last_seen_at` cargado
     * @return array<int, array{status: string, turn: int|null, lastSeenAt: string|null}> por id de jugador
     */
    public function for(Collection $users): array
    {
        $ids = $users->pluck('id');
        $turns = [];
        $started = GameMatch::query()->where('status', MatchStatus::Started->value)
            ->whereIn('mode', [MatchMode::Single->value, MatchMode::Friend->value])
            ->where(fn ($q) => $q->whereIn('user_id', $ids)->orWhereIn('opponent_id', $ids))
            ->orderBy('id')
            ->get(['id', 'user_id', 'opponent_id', 'turns']);
        foreach ($started as $match) {
            foreach ([$match->user_id, $match->opponent_id] as $id) {
                $turns[$id] = max(1, (int) $match->turns);
            }
        }

        $cut = now()->subSeconds((int) config('stramers.presence.online_seconds'));

        return $users->mapWithKeys(function (User $user) use ($turns, $cut) {
            $seen = $user->last_seen_at;
            $status = match (true) {
                isset($turns[$user->id]) => self::PLAYING,
                $seen !== null && $seen->gte($cut) => self::MENU,
                default => self::OFFLINE,
            };

            return [$user->id => [
                'status' => $status,
                'turn' => $status === self::PLAYING ? $turns[$user->id] : null,
                'lastSeenAt' => $status === self::OFFLINE ? $seen?->toIso8601String() : null,
            ]];
        })->all();
    }
}
