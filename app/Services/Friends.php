<?php

namespace App\Services;

use App\Models\FriendRequest;
use App\Models\Friendship;
use App\Models\User;
use App\Notifications\FriendRequestReceived;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Reglas sociales: solicitudes de amistad y consulta de amistades.
 */
class Friends
{
    /** ¿Son amigos? La amistad se guarda en los dos sentidos. */
    public function areFriends(User $a, User $b): bool
    {
        return Friendship::where('user_id', $a->id)->where('friend_id', $b->id)->exists();
    }

    /**
     * Envía una solicitud de amistad al jugador con ese nick (sin distinguir mayúsculas) y le notifica.
     * Se rechaza, con un mensaje que explica el motivo, a uno mismo, a un nick que no existe, a un amigo
     * y si ya hay una solicitud pendiente entre los dos (en cualquier sentido).
     *
     * @throws ValidationException
     */
    public function request(User $sender, string $nick): FriendRequest
    {
        $recipient = User::whereRaw('lower(nick) = ?', [mb_strtolower($nick)])->first();

        $reason = match (true) {
            $recipient === null => 'No existe ningún jugador con ese nick',
            $recipient->is($sender) => 'No puedes enviarte una solicitud a ti mismo',
            $this->areFriends($sender, $recipient) => 'Ya sois amigos',
            $this->hasPending($sender, $recipient) => 'Ya hay una solicitud pendiente entre vosotros',
            default => null,
        };

        if ($reason) {
            throw ValidationException::withMessages(['nick' => $reason]);
        }

        return DB::transaction(function () use ($sender, $recipient) {
            $request = FriendRequest::create(['sender_id' => $sender->id, 'recipient_id' => $recipient->id]);
            $recipient->notify(new FriendRequestReceived($sender));

            return $request;
        });
    }

    private function hasPending(User $a, User $b): bool
    {
        return FriendRequest::where(fn ($q) => $q->where('sender_id', $a->id)->where('recipient_id', $b->id))
            ->orWhere(fn ($q) => $q->where('sender_id', $b->id)->where('recipient_id', $a->id))
            ->exists();
    }
}
