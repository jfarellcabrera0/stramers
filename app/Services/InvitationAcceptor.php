<?php

namespace App\Services;

use App\Enums\InvitationStatus;
use App\Events\MatchStarted;
use App\Exceptions\InvitationBusy;
use App\Exceptions\InvitationConflict;
use App\Exceptions\MatchEngineFailed;
use App\Models\GameMatch;
use App\Models\MatchInvitation;
use App\Models\User;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Aceptar una invitación crea la partida entre amigos, todo o nada (CAP18-F01-AC04, GAP-048).
 *
 * Orden de bloqueos, siempre el mismo (también en `Invitations::send`): cerrojos de «iniciar partida» de los dos jugadores (por id
 * ascendente; son los de `POST /partidas`, así una partida contra la IA no se crea a la vez; si no se obtienen enseguida, 423 y se
 * reintenta) -> filas de los dos jugadores (por id) -> la invitación (UPDATE condicional a `pending` y sin caducar: de dos
 * aceptaciones, o de aceptar y cancelar a la vez, gana una) -> la partida.
 * Node corre FUERA de la transacción (ADR-0006), con los cerrojos de caché ya tomados: dentro solo hay bloqueo de filas, la
 * reclamación, la re-comprobación (si cambió un mazo o apareció otra partida, no se guarda nada y se reintenta) y el INSERT.
 */
class InvitationAcceptor
{
    public function __construct(
        private readonly Invitations $invitations,
        private readonly FriendMatchStarter $starter,
        private readonly MatchLifecycle $lifecycle,
        private readonly Friends $friends,
    ) {}

    /**
     * @throws InvitationConflict si ya no se puede aceptar (resuelta, caducada, sin amistad, sin mazo o con partida en curso)
     * @throws InvitationBusy si hay que reintentar (cerrojo ocupado, mazo cambiado o semilla repetida)
     * @throws MatchEngineFailed si el motor falla (no se guarda nada)
     */
    public function accept(MatchInvitation $invitation): GameMatch
    {
        $ids = [$invitation->from_id, $invitation->to_id];
        sort($ids);
        $locks = [];

        try {
            foreach ($ids as $id) {
                $lock = Cache::lock("match-start:{$id}", 15);
                $lock->block((int) config('stramers.invitations.lock_wait_seconds'));
                $locks[] = $lock;
            }

            return $this->acceptLocked($invitation);
        } catch (LockTimeoutException) {
            throw new InvitationBusy('Hay otra partida iniciándose. Inténtalo de nuevo.');
        } finally {
            foreach ($locks as $lock) {
                $lock->release();
            }
        }
    }

    private function acceptLocked(MatchInvitation $invitation): GameMatch
    {
        // Antes de gastar el motor: ¿sigue pendiente y pueden jugar los dos?
        $current = MatchInvitation::find($invitation->id);
        if ($current?->status !== InvitationStatus::Pending || $current->expires_at->lte(now())) {
            throw $this->invitations->conflictFor($invitation->id);
        }
        [$host, $guest] = [User::findOrFail($invitation->from_id), User::findOrFail($invitation->to_id)];
        $this->assertCanPlay($host, $guest);

        $prepared = $this->starter->prepare($host, $host->selectedDeck, $guest, $guest->selectedDeck); // Node, sin transacción
        $decks = [$host->selected_deck_id, $guest->selected_deck_id];

        $match = DB::transaction(function () use ($invitation, $prepared, $decks) {
            $users = User::query()->whereIn('id', [$invitation->from_id, $invitation->to_id])->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            [$host, $guest] = [$users[$invitation->from_id], $users[$invitation->to_id]];

            $claimed = MatchInvitation::whereKey($invitation->id)
                ->where('status', InvitationStatus::Pending->value)
                ->where('expires_at', '>', now())
                ->update(['status' => InvitationStatus::Accepted->value]);
            if ($claimed === 0) {
                return null; // otra petición la resolvió o caducó: el motivo lo da `accept`, fuera de la transacción
            }

            $this->assertCanPlay($host, $guest);
            if ([$host->selected_deck_id, $guest->selected_deck_id] !== $decks) { // la partida se preparó con otros mazos
                throw new InvitationBusy('Un mazo ha cambiado. Inténtalo de nuevo.');
            }

            $accepted = MatchInvitation::findOrFail($invitation->id);
            try {
                $this->starter->persist($prepared, $accepted);
            } catch (UniqueConstraintViolationException) { // semilla repetida del anfitrión: prácticamente imposible
                throw new InvitationBusy('No se ha podido crear la partida. Inténtalo de nuevo.');
            }
            MatchInvitation::whereKey($invitation->id)->update(['match_id' => $prepared->id]);
            // Quien entra en una partida no puede tener otra invitación enviada esperando (una enviada pendiente por jugador).
            $this->invitations->cancelSentBy($guest);
            MatchStarted::dispatch($prepared);

            return $prepared;
        });

        return $match ?? throw $this->invitations->conflictFor($invitation->id);
    }

    /** Amistad, mazo de cada uno y ninguno en una partida. Con la invitación aún pendiente: se explica sin resolverla. */
    private function assertCanPlay(User $host, User $guest): void
    {
        $problem = match (true) {
            ! $this->friends->areFriends($host, $guest) => 'Ya no sois amigos',
            $host->selected_deck_id === null => "{$host->nick} no tiene mazo seleccionado",
            $guest->selected_deck_id === null => 'Elige un mazo',
            $this->lifecycle->current($host) !== null => "{$host->nick} ya está en una partida",
            $this->lifecycle->current($guest) !== null => 'Ya estás en una partida',
            default => null,
        };
        if ($problem !== null) {
            throw new InvitationConflict($problem, resolved: false);
        }
    }
}
