<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

/**
 * Notificación de base de datos «Logro desbloqueado: <nombre>». Sigue el contrato de notificaciones
 * del juego: { kind, actor_nick, text, url }; no hay actor, así que `actor_nick` es null.
 */
class AchievementUnlocked extends Notification
{
    public function __construct(private readonly string $name) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, string|null> */
    public function toArray(object $notifiable): array
    {
        return [
            'kind' => 'achievement',
            'actor_nick' => null,
            'text' => "Logro desbloqueado: {$this->name}",
            'url' => route('achievements.index', absolute: false),
        ];
    }
}
