<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Notifications\Notification;

/**
 * Notificación de base de datos: «<nick> quiere ser tu amigo». El formato de `data` es el contrato de
 * notificaciones del juego: { kind, actor_nick, text, url } (lo reutilizan los mensajes en v0.1/24).
 */
class FriendRequestReceived extends Notification
{
    public function __construct(private readonly User $sender) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, string> */
    public function toArray(object $notifiable): array
    {
        return [
            'kind' => 'friend_request',
            'actor_nick' => $this->sender->nick,
            'text' => "{$this->sender->nick} quiere ser tu amigo",
            'url' => route('friends.index', absolute: false),
        ];
    }
}
