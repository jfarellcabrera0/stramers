<?php

namespace Tests\Feature\Friends\Concerns;

use App\Enums\InvitationStatus;
use App\Models\Friendship;
use App\Models\MatchInvitation;
use App\Models\User;
use App\Services\Invitations;

/** Ayudas de los tests de invitaciones y de partidas entre amigos (se usa junto a `BuildsMatchTables`, que da `player()`). */
trait BuildsInvitations
{
    /** Jugador con el kit inicial y su mazo seleccionado (el kit crea el mazo). */
    protected function friendPlayer(): User
    {
        $user = $this->player();
        $this->assertNotNull($user->selected_deck_id);

        return $user;
    }

    protected function befriend(User $a, User $b): void
    {
        Friendship::create(['user_id' => $a->id, 'friend_id' => $b->id]);
        Friendship::create(['user_id' => $b->id, 'friend_id' => $a->id]);
    }

    /** @return array{0: User, 1: User, 2: MatchInvitation} anfitrión, invitado y la invitación pendiente */
    protected function pending(): array
    {
        [$a, $b] = [$this->friendPlayer(), $this->friendPlayer()];
        $this->befriend($a, $b);

        return [$a, $b, app(Invitations::class)->send($a, $b)];
    }

    protected function accept(User $as, MatchInvitation $invitation)
    {
        return $this->actingAs($as)->postJson("/invitaciones/{$invitation->id}/aceptar");
    }

    /** Invitación en el estado dado entre dos jugadores, y su amistad si se pide: lo que `FriendMatchStarter` exige. */
    protected function invitationBetween(User $from, User $to, InvitationStatus $status = InvitationStatus::Accepted, bool $befriend = true): MatchInvitation
    {
        if ($befriend) {
            $this->befriend($from, $to);
        }
        $invitation = new MatchInvitation;
        $invitation->from_id = $from->id;
        $invitation->to_id = $to->id;
        $invitation->status = $status;
        $invitation->expires_at = now()->addMinutes(2);
        $invitation->save();

        return $invitation;
    }
}
