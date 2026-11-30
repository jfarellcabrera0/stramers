<?php

namespace App\Services;

use App\Enums\InvitationStatus;
use App\Events\InvitationReceived;
use App\Models\MatchInvitation;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Reglas de las invitaciones a partidas entre amigos. La autorización (amigos, mazo, duplicados) vive en
 * `InvitationPolicy`; aquí solo se crea la invitación y se avisa al invitado tras el commit.
 */
class Invitations
{
    public function send(User $from, User $to): MatchInvitation
    {
        return DB::transaction(function () use ($from, $to) {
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
    }
}
