<?php

namespace App\Services;

use App\Enums\InvitationStatus;
use App\Events\MatchStarted;
use App\Exceptions\InvitationConflict;
use App\Exceptions\MatchEngineFailed;
use App\Models\GameMatch;
use App\Models\MatchInvitation;
use App\Models\User;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Aceptar una invitación crea la partida entre amigos, todo o nada (CAP18-F01-AC04, GAP-048).
 *
 * Orden de bloqueos, siempre el mismo: cerrojos de «iniciar partida» de los dos jugadores (por id ascendente; son los de
 * `POST /partidas`, así una partida contra la IA no se crea a la vez) -> filas de los dos jugadores (por id) -> la invitación
 * (UPDATE condicional a `pending` y sin caducar: de dos aceptaciones, o de aceptar y cancelar a la vez, gana una) -> la partida.
 * Si cualquier comprobación o el motor fallan, la transacción se deshace entera y la invitación sigue como estaba.
 * El motor corre dentro de la transacción (aceptar es raro y la partida y la invitación deben quedar juntas).
 */
class InvitationAcceptor
{
    public function __construct(
        private readonly Invitations $invitations,
        private readonly MatchService $matches,
        private readonly MatchLifecycle $lifecycle,
        private readonly Friends $friends,
    ) {}

    /**
     * @throws InvitationConflict si ya no se puede aceptar (resuelta, caducada, sin amistad, sin mazo o con partida en curso)
     * @throws MatchEngineFailed si el motor falla (no se guarda nada)
     */
    public function accept(MatchInvitation $invitation): GameMatch
    {
        $ids = [$invitation->from_id, $invitation->to_id];
        sort($ids);
        $locks = [];

        try {
            foreach ($ids as $id) {
                $lock = Cache::lock("match-start:{$id}", 30);
                $lock->block(5);
                $locks[] = $lock;
            }

            $match = DB::transaction(fn () => $this->acceptLocked($invitation, $ids));
            if ($match === null) { // fuera de la transacción: caducar una vencida debe quedar guardado
                throw $this->invitations->conflictFor($invitation->id);
            }
        } catch (LockTimeoutException) {
            throw new InvitationConflict('No se ha podido aceptar. Inténtalo de nuevo.');
        } finally {
            foreach ($locks as $lock) {
                $lock->release();
            }
        }

        return $match;
    }

    /** @param array<int, int> $ids */
    private function acceptLocked(MatchInvitation $invitation, array $ids): ?GameMatch
    {
        $users = User::query()->whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
        $host = $users[$invitation->from_id];
        $guest = $users[$invitation->to_id];

        $claimed = MatchInvitation::whereKey($invitation->id)
            ->where('status', InvitationStatus::Pending->value)
            ->where('expires_at', '>', now())
            ->update(['status' => InvitationStatus::Accepted->value]);
        if ($claimed === 0) {
            return null; // otra petición la resolvió o caducó: el motivo lo da `accept`
        }

        $problem = match (true) {
            ! $this->friends->areFriends($host, $guest) => 'Ya no sois amigos',
            $host->selected_deck_id === null => "{$host->nick} no tiene mazo seleccionado",
            $guest->selected_deck_id === null => 'Elige un mazo',
            $this->lifecycle->current($host) !== null => "{$host->nick} ya está en una partida",
            $this->lifecycle->current($guest) !== null => 'Ya estás en una partida',
            default => null,
        };
        if ($problem !== null) {
            throw new InvitationConflict($problem);
        }

        $invitation->forceFill(['status' => InvitationStatus::Accepted]);
        $match = $this->matches->startFriend($host, $host->selectedDeck, $guest, $guest->selectedDeck, $invitation);
        MatchInvitation::whereKey($invitation->id)->update(['match_id' => $match->id]);
        MatchStarted::dispatch($match);

        return $match;
    }
}
