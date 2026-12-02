<?php

namespace App\Services;

use App\Enums\MatchMode;
use App\Enums\MatchStatus;
use App\Models\GameMatch;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Las partidas entre amigos terminadas de un jugador (CAP18-F03-AC01, AC02; GAP-059): su historial y sus victorias y derrotas
 * contra amigos, aparte de las de la IA (`GameMatch::valid()` no las incluye). Lo guardado es el resultado del canal 0 (GAP-042):
 * aquí se invierte para quien fue el invitado. Solo salen la fecha, el rival, el resultado y los turnos: nada del estado oculto.
 */
class FriendMatchHistory
{
    /** Las terminadas entre amigos del jugador, como anfitrión o como invitado. */
    private function finished(User $user): Builder
    {
        return GameMatch::query()
            ->where('mode', MatchMode::Friend->value)
            ->where('status', MatchStatus::Finished->value)
            ->whereNotNull('result')
            ->where(fn ($query) => $query->where('user_id', $user->id)->orWhere('opponent_id', $user->id));
    }

    /**
     * Más recientes primero.
     *
     * `rival` es el nick, o «Jugador eliminado» (con `rival_deleted`) si su cuenta se borró (CAP18-F03-AC04, GAP-061).
     *
     * @return array<int, array{played_at: string, rival: string, rival_deleted: bool, result: string, turns: int|null}>
     */
    public function for(User $user, int $limit = 50): array
    {
        return $this->finished($user)->with(['user:id,nick', 'opponent:id,nick'])
            ->orderByDesc('finished_at')->orderByDesc('id')->limit($limit)->get()
            ->map(fn (GameMatch $match) => [
                'played_at' => $match->finished_at->toIso8601String(),
                'rival' => $match->rivalOf($user)?->nick ?? GameMatch::DELETED_RIVAL,
                'rival_deleted' => $match->rivalOf($user) === null,
                'result' => $match->resultFor($user),
                'turns' => $match->turns,
            ])->all();
    }

    /** @return array{wins: int, losses: int} los empates no cuentan para ninguno */
    public function record(User $user): array
    {
        $record = ['wins' => 0, 'losses' => 0];
        foreach ($this->finished($user)->get(['id', 'user_id', 'opponent_id', 'mode', 'result']) as $match) {
            match ($match->resultFor($user)) {
                'win' => $record['wins']++,
                'lose' => $record['losses']++,
                default => null,
            };
        }

        return $record;
    }
}
