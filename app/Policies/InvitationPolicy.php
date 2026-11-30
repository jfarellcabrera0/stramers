<?php

namespace App\Policies;

use App\Models\MatchInvitation;
use App\Models\User;
use App\Services\Friends;
use Illuminate\Auth\Access\Response;

/**
 * Quién puede invitar a quién (CAP18-F01). Solo a amigos, con mazo seleccionado, no a uno mismo y no a quien ya
 * tiene una invitación tuya pendiente. «No existe» y «no es tu amigo» dan el mismo mensaje (`NOT_FRIEND`) para no
 * revelar si un nick existe fuera de la amistad. Que el invitado esté ya en una partida es de v0.3/05 (CAP18-F01-AC03).
 */
class InvitationPolicy
{
    public const NOT_FRIEND = 'Solo puedes invitar a tus amigos';

    public function __construct(private readonly Friends $friends) {}

    public function invite(User $from, User $to): Response
    {
        return match (true) {
            $from->is($to) => Response::deny('No puedes invitarte a ti mismo'),
            ! $this->friends->areFriends($from, $to) => Response::deny(self::NOT_FRIEND),
            ! $from->selectedDeck()->exists() => Response::deny('Elige un mazo'),
            MatchInvitation::open()->where('from_id', $from->id)->where('to_id', $to->id)->exists() => Response::deny('Ya has invitado a este amigo: espera su respuesta'),
            default => Response::allow(),
        };
    }
}
