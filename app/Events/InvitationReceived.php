<?php

namespace App\Events;

use App\Models\MatchInvitation;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * El jugador ha recibido una invitación a una partida entre amigos. Se difunde por `private-player.{id}` del invitado
 * después del commit (ADR-0008). La carga es el contrato exacto `{ invitationId, fromNick, expiresAt }`: nada privado
 * del remitente (ni su id, su mazo o su correo) viaja por el websocket.
 */
class InvitationReceived implements ShouldBroadcast, ShouldDispatchAfterCommit
{
    use Dispatchable, InteractsWithSockets;

    public readonly int $toId;

    public readonly int $invitationId;

    public readonly string $fromNick;

    public readonly string $expiresAt;

    public function __construct(MatchInvitation $invitation)
    {
        $this->toId = $invitation->to_id;
        $this->invitationId = $invitation->id;
        $this->fromNick = $invitation->from->nick;
        $this->expiresAt = $invitation->expires_at->toIso8601String();
    }

    public function broadcastOn(): PrivateChannel
    {
        // El id interno solo forma el nombre del canal, que autoriza routes/channels.php.
        return new PrivateChannel('player.'.$this->toId);
    }

    public function broadcastAs(): string
    {
        return 'InvitationReceived';
    }

    /** @return array{invitationId: int, fromNick: string, expiresAt: string} */
    public function broadcastWith(): array
    {
        return [
            'invitationId' => $this->invitationId,
            'fromNick' => $this->fromNick,
            'expiresAt' => $this->expiresAt,
        ];
    }
}
