<?php

namespace App\Services;

use App\Enums\InvitationStatus;
use App\Events\InvitationReceived;
use App\Events\InvitationResolved;
use App\Exceptions\InvitationConflict;
use App\Models\MatchInvitation;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Ciclo de vida de las invitaciones a partidas entre amigos (CAP18-F01). La autorización (amigos, mazo, partida en curso) vive en
 * `InvitationPolicy`; aquí se crea (una pendiente enviada por jugador), se rechaza, se cancela y se caduca (OQ-018, 2 minutos).
 * Salir de `pending` es siempre un UPDATE condicional al estado y a que no haya caducado: de dos peticiones a la vez gana una
 * y la otra recibe un 409 con el motivo (GAP-047). Aceptar vive en `InvitationAcceptor`.
 */
class Invitations
{
    public const PENDING_MESSAGE = 'Ya tienes una invitación pendiente';

    /**
     * Crea la invitación y avisa al invitado tras el commit. Primer bloqueo, el del remitente (orden jugador -> invitación -> partida),
     * así dos envíos a la vez se serializan donde hay bloqueo de filas; donde no (SQLite) o no hay índice parcial (MySQL), el resto
     * lo cubre el índice único parcial `match_invitations_one_pending_per_sender`.
     *
     * @throws InvitationConflict si el remitente ya tiene una invitación pendiente
     */
    public function send(User $from, User $to): MatchInvitation
    {
        try {
            return DB::transaction(function () use ($from, $to) {
                User::query()->whereKey($from->id)->lockForUpdate()->value('id');
                // Una vencida que nadie ha barrido aún no cuenta: se caduca antes de mirar si hay otra pendiente.
                $this->expireStale($from);

                if (MatchInvitation::where('from_id', $from->id)->where('status', InvitationStatus::Pending->value)->exists()) {
                    throw new InvitationConflict(self::PENDING_MESSAGE);
                }

                $invitation = new MatchInvitation;
                $invitation->from_id = $from->id;
                $invitation->to_id = $to->id;
                $invitation->status = InvitationStatus::Pending;
                // Caducidad configurable (OQ-018, 2 minutos por defecto).
                $invitation->expires_at = now()->addSeconds((int) config('stramers.invitations.ttl_seconds'));
                $invitation->save();

                InvitationReceived::dispatch($invitation);

                return $invitation;
            });
        } catch (UniqueConstraintViolationException) { // otra petición del mismo remitente se adelantó
            throw new InvitationConflict(self::PENDING_MESSAGE);
        }
    }

    /** El invitado la rechaza. @throws InvitationConflict si ya estaba resuelta o caducada */
    public function decline(MatchInvitation $invitation): void
    {
        $this->resolve($invitation, InvitationStatus::Declined);
    }

    /** Quien invitó la cancela. @throws InvitationConflict si ya estaba resuelta o caducada */
    public function cancel(MatchInvitation $invitation): void
    {
        $this->resolve($invitation, InvitationStatus::Cancelled);
    }

    private function resolve(MatchInvitation $invitation, InvitationStatus $to): void
    {
        $updated = DB::transaction(function () use ($invitation, $to) {
            $updated = MatchInvitation::whereKey($invitation->id)
                ->where('status', InvitationStatus::Pending->value)
                ->where('expires_at', '>', now())
                ->update(['status' => $to->value]);

            if ($updated === 1) {
                InvitationResolved::dispatch($invitation, $to);
            }

            return $updated;
        });

        if ($updated === 0) { // fuera de la transacción: caducar una vencida debe quedar guardado
            throw $this->conflictFor($invitation->id);
        }
    }

    /**
     * Pasa a `expired` las pendientes vencidas (de un jugador como remitente o invitado, o de todos) y avisa a los dos de cada una.
     * Devuelve cuántas. La llama la tarea programada, pero también quien lee o envía: no se depende solo de ella.
     */
    public function expireStale(?User $user = null): int
    {
        $count = 0;
        $stale = MatchInvitation::query()
            ->where('status', InvitationStatus::Pending->value)
            ->where('expires_at', '<=', now())
            ->when($user, fn ($query) => $query->where(fn ($q) => $q->where('from_id', $user->id)->orWhere('to_id', $user->id)))
            ->get();

        foreach ($stale as $invitation) {
            $updated = MatchInvitation::whereKey($invitation->id)->where('status', InvitationStatus::Pending->value)
                ->update(['status' => InvitationStatus::Expired->value]);
            if ($updated === 1) {
                InvitationResolved::dispatch($invitation, InvitationStatus::Expired);
                $count++;
            }
        }

        return $count;
    }

    /**
     * Lo que ve el jugador al cargar cualquier página (GAP-039): las pendientes recibidas y la enviada, ya sin las vencidas.
     *
     * @return array{received: array<int, array{invitationId: int, fromNick: string, expiresAt: string}>, sent: array{invitationId: int, toNick: string, expiresAt: string}|null}
     */
    public function pendingFor(User $user): array
    {
        $this->expireStale($user);

        $received = MatchInvitation::with('from')->where('to_id', $user->id)->where('status', InvitationStatus::Pending->value)
            ->orderBy('id')->get()
            ->map(fn (MatchInvitation $i) => ['invitationId' => $i->id, 'fromNick' => $i->from->nick, 'expiresAt' => $i->expires_at->toIso8601String()])
            ->values()->all();
        $sent = MatchInvitation::with('to')->where('from_id', $user->id)->where('status', InvitationStatus::Pending->value)->first();

        return [
            'received' => $received,
            'sent' => $sent ? ['invitationId' => $sent->id, 'toNick' => $sent->to->nick, 'expiresAt' => $sent->expires_at->toIso8601String()] : null,
        ];
    }

    /** El motivo, para el jugador, de que la invitación ya no se pueda responder; si venció sin barrer, la caduca. */
    public function conflictFor(int $invitationId): InvitationConflict
    {
        $invitation = MatchInvitation::find($invitationId);
        if ($invitation?->status === InvitationStatus::Pending) {
            $this->expireStale();
            $invitation = $invitation->fresh();
        }

        return new InvitationConflict(match ($invitation?->status) {
            InvitationStatus::Accepted => 'La invitación ya se ha aceptado',
            InvitationStatus::Declined => 'La invitación se ha rechazado',
            InvitationStatus::Cancelled => 'La invitación se ha cancelado',
            InvitationStatus::Expired => 'La invitación ha caducado',
            default => 'La invitación ya no está disponible',
        });
    }
}
