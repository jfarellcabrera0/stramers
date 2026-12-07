<?php

namespace App\Actions\Jetstream;

use App\Enums\MatchMode;
use App\Enums\MatchStatus;
use App\Models\GameMatch;
use App\Models\User;
use App\Services\MatchForfeit;
use App\Services\MatchLifecycle;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Laravel\Jetstream\Contracts\DeletesUsers;

/**
 * Borra una cuenta (CAP18-F03-AC04, GAP-061, GAP-063). Sus partidas contra la IA se borran con ella. Las partidas entre amigos se
 * conservan para el otro jugador (`user_id` y `opponent_id` son `nullOnDelete`, él ve «Jugador eliminado»): las que seguían en
 * curso terminan antes por abandono (como `MatchForfeit`: sin monedas, XP ni logros), y la que se queda sin ninguno de los dos
 * jugadores se borra. Nada del otro jugador se toca.
 */
class DeleteUser implements DeletesUsers
{
    private const ATTEMPTS = 3;

    public function __construct(private readonly MatchForfeit $forfeit, private readonly MatchLifecycle $lifecycle) {}

    /**
     * Delete the given user.
     */
    public function delete(User $user): void
    {
        $user->deleteProfilePhoto();
        $user->tokens->each->delete();

        // Las de más de 24 h caducan como siempre (sin ganador): no se cierran por abandono.
        $this->lifecycle->abandonStale($user);
        // Abandonar corre el motor (Node), que va FUERA de las transacciones (ADR-0006): antes del borrado.
        foreach ($this->friendMatches($user)->where('status', MatchStatus::Started->value)->get() as $match) {
            $this->forfeit($match, $user);
        }

        // Dos borrados a la vez con partidas cruzadas: el orden de bloqueo es siempre el mismo (jugador y luego sus partidas por id)
        // y, si aun así Postgres elige una víctima (40P01), se reintenta la transacción entera.
        DB::transaction(function () use ($user) {
            // Primero la fila del jugador, como `MatchService`, `Wallet` e `InvitationAcceptor` (jugador y luego partida): aceptar una
            // invitación a la vez espera a este borrado, o su partida ya existe y la barre el UPDATE de abajo.
            User::query()->whereKey($user->id)->lockForUpdate()->value('id');
            $this->friendMatches($user)->orderBy('id')->lockForUpdate()->pluck('id');

            // Las de la IA y las de tutorial (de un solo jugador); las de amigos se cierran aparte.
            GameMatch::query()->where('user_id', $user->id)->where('mode', '!=', MatchMode::Friend->value)->delete();
            // Una en curso que no se pudo cerrar (motor caído, sin estado) o que nació entre medias: no se retoma contra «Jugador eliminado».
            $this->friendMatches($user)->where('status', MatchStatus::Started->value)->update(['status' => MatchStatus::Abandoned->value]);

            $user->delete();

            GameMatch::query()->where('mode', MatchMode::Friend->value)->whereNull('user_id')->whereNull('opponent_id')->delete();
        }, self::ATTEMPTS);
    }

    /** Pierde por abandono quien borra. Si cambió `seq` entre la lectura y el UPDATE (tiempo de turno, acción del rival) se reintenta. */
    private function forfeit(GameMatch $match, User $user): void
    {
        for ($attempt = 0; $attempt < self::ATTEMPTS; $attempt++) {
            $fresh = GameMatch::find($match->id);
            if ($fresh === null || $fresh->status !== MatchStatus::Started) {
                return;
            }
            try {
                if ($this->forfeit->forfeit($fresh, (int) $fresh->channelOf($user))) {
                    return;
                }
            } catch (\Throwable $e) {
                report($e); // si no se puede cerrar con el motor, queda abandonada en la transacción

                return;
            }
        }
    }

    /** @return Builder<GameMatch> las partidas entre amigos del usuario, como anfitrión o como invitado */
    private function friendMatches(User $user): Builder
    {
        return GameMatch::query()->where('mode', MatchMode::Friend->value)
            ->where(fn ($query) => $query->where('user_id', $user->id)->orWhere('opponent_id', $user->id));
    }
}
