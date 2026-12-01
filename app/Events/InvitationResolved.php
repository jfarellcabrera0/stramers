<?php

namespace App\Events;

use App\Enums\InvitationStatus;
use App\Models\MatchInvitation;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Una invitación pendiente se ha rechazado, cancelado o caducado: desaparece para los dos (CAP18-F01-AC02). Se difunde por el
 * `private-player.{id}` de quien invitó y del invitado tras el commit, con la carga `{ invitationId, status }`.
 */
class InvitationResolved implements ShouldBroadcast, ShouldDispatchAfterCommit
{
    use Dispatchable, InteractsWithSockets;

    public readonly int $invitationId;

    public readonly int $fromId;

    public readonly int $toId;

    public function __construct(MatchInvitation $invitation, public readonly InvitationStatus $status)
    {
        $this->invitationId = $invitation->id;
        $this->fromId = $invitation->from_id;
        $this->toId = $invitation->to_id;
    }

    /** @return array<int, PrivateChannel> */
    public function broadcastOn(): array
    {
        return [new PrivateChannel('player.'.$this->fromId), new PrivateChannel('player.'.$this->toId)];
    }

    public function broadcastAs(): string
    {
        return 'InvitationResolved';
    }

    /** @return array{invitationId: int, status: string} */
    public function broadcastWith(): array
    {
        return ['invitationId' => $this->invitationId, 'status' => $this->status->value];
    }
}
