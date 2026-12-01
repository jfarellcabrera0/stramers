<?php

namespace App\Events;

use App\Models\GameMatch;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Se ha aceptado una invitación y la partida entre amigos existe: se avisa a los dos jugadores por su `private-player.{id}`
 * después del commit, para que sus navegadores entren en ella (CAP18-F01-AC04). La carga es solo `{ matchId }`: el estado
 * de la partida se pide después a `GET /partidas/{match}`, que entrega a cada uno la vista de su canal.
 */
class MatchStarted implements ShouldBroadcast, ShouldDispatchAfterCommit
{
    use Dispatchable, InteractsWithSockets;

    public readonly int $matchId;

    public readonly int $hostId;

    public readonly int $guestId;

    public function __construct(GameMatch $match)
    {
        $this->matchId = $match->id;
        $this->hostId = $match->user_id;
        $this->guestId = $match->opponent_id;
    }

    /** @return array<int, PrivateChannel> */
    public function broadcastOn(): array
    {
        return [new PrivateChannel('player.'.$this->hostId), new PrivateChannel('player.'.$this->guestId)];
    }

    public function broadcastAs(): string
    {
        return 'MatchStarted';
    }

    /** @return array{matchId: int} */
    public function broadcastWith(): array
    {
        return ['matchId' => $this->matchId];
    }
}
