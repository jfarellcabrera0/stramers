<?php

namespace App\Policies;

use App\Enums\InvitationStatus;
use App\Models\MatchInvitation;
use App\Models\User;
use App\Services\Friends;
use App\Services\MatchLifecycle;
use Illuminate\Auth\Access\Response;

/**
 * Quién puede invitar a quién (CAP18-F01-AC02, AC03; GAP-040 y GAP-049) y quién responde a una invitación.
 * «No existe» y «no es tu amigo» dan el mismo mensaje (`NOT_FRIEND`) para no revelar si un nick existe fuera de la amistad;
 * los demás motivos solo se dan tras comprobar la amistad, así que solo los ve un amigo. «En una partida» es contra la IA o
 * contra un amigo, como anfitrión o como invitado (`MatchLifecycle::current`, GAP-043).
 */
class InvitationPolicy
{
    public const NOT_FRIEND = 'Solo puedes invitar a tus amigos';

    public function __construct(private readonly Friends $friends, private readonly MatchLifecycle $lifecycle) {}

    public function invite(User $from, User $to): Response
    {
        return match (true) {
            $from->is($to) => Response::deny('No puedes invitarte a ti mismo'),
            ! $this->friends->areFriends($from, $to) => Response::deny(self::NOT_FRIEND),
            ! $from->selectedDeck()->exists() => Response::deny('Elige un mazo'),
            $this->hasPendingSent($from) => Response::deny('Ya tienes una invitación pendiente'),
            $this->lifecycle->current($from) !== null => Response::deny('Ya estás en una partida'),
            ! $to->selectedDeck()->exists() => Response::deny("{$to->nick} no tiene mazo seleccionado"),
            $this->lifecycle->current($to) !== null => Response::deny("{$to->nick} ya está en una partida"),
            default => Response::allow(),
        };
    }

    /** Solo el invitado acepta o rechaza; para cualquier otro la invitación no existe (404). */
    public function respond(User $user, MatchInvitation $invitation): Response
    {
        return $invitation->to_id === $user->id ? Response::allow() : Response::denyAsNotFound();
    }

    /** Solo quien invitó la cancela; para cualquier otro la invitación no existe (404). */
    public function cancel(User $user, MatchInvitation $invitation): Response
    {
        return $invitation->from_id === $user->id ? Response::allow() : Response::denyAsNotFound();
    }

    private function hasPendingSent(User $from): bool
    {
        return MatchInvitation::where('from_id', $from->id)->where('status', InvitationStatus::Pending->value)->where('expires_at', '>', now())->exists();
    }
}
