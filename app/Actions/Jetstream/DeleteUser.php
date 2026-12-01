<?php

namespace App\Actions\Jetstream;

use App\Enums\MatchMode;
use App\Enums\MatchStatus;
use App\Models\GameMatch;
use App\Models\User;
use App\Services\MatchForfeit;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Laravel\Jetstream\Contracts\DeletesUsers;

/**
 * Borra una cuenta (CAP18-F03-AC04, GAP-061). Sus partidas contra la IA se borran con ella. Las partidas entre amigos se conservan
 * para el otro jugador (`user_id` y `opponent_id` son `nullOnDelete`, él ve «Jugador eliminado»): las que seguían en curso terminan
 * antes por abandono (como `MatchForfeit`: sin monedas, XP ni logros), y la que se queda sin ninguno de los dos jugadores se borra.
 * Nada del otro jugador se toca.
 */
class DeleteUser implements DeletesUsers
{
    public function __construct(private readonly MatchForfeit $forfeit) {}

    /**
     * Delete the given user.
     */
    public function delete(User $user): void
    {
        $user->deleteProfilePhoto();
        $user->tokens->each->delete();

        // Abandonar corre el motor (Node), que va FUERA de las transacciones (ADR-0006): antes del borrado.
        foreach ($this->friendMatches($user)->where('status', MatchStatus::Started->value)->get() as $match) {
            try {
                $this->forfeit->forfeit($match, (int) $match->channelOf($user));
            } catch (\Throwable $e) {
                report($e); // si no se puede cerrar con el motor, queda abandonada abajo
            }
        }

        DB::transaction(function () use ($user) {
            GameMatch::query()->where('user_id', $user->id)->where('mode', MatchMode::Single->value)->delete();
            // Una en curso que no se pudo cerrar (motor caído, sin estado) o que nació entre medias: no se retoma contra «Jugador eliminado».
            $this->friendMatches($user)->where('status', MatchStatus::Started->value)->update(['status' => MatchStatus::Abandoned->value]);

            $user->delete();

            GameMatch::query()->where('mode', MatchMode::Friend->value)->whereNull('user_id')->whereNull('opponent_id')->delete();
        });
    }

    /** @return Builder<GameMatch> las partidas entre amigos del usuario, como anfitrión o como invitado */
    private function friendMatches(User $user): Builder
    {
        return GameMatch::query()->where('mode', MatchMode::Friend->value)
            ->where(fn ($query) => $query->where('user_id', $user->id)->orWhere('opponent_id', $user->id));
    }
}
