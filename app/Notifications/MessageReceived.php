<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Notifications\Notification;

/**
 * Notificación de base de datos: «<nick> te ha enviado un mensaje». Sigue el contrato de notificaciones
 * del juego: { kind, actor_nick, text, url }.
 */
class MessageReceived extends Notification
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
            'kind' => 'message',
            'actor_nick' => $this->sender->nick,
            'text' => "{$this->sender->nick} te ha enviado un mensaje",
            'url' => route('messages.show', $this->sender->nick, absolute: false),
        ];
    }
}
