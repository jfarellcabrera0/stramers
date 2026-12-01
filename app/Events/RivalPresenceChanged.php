<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * El rival de una partida entre amigos se ha desconectado (`away`, con los segundos que le quedan para volver) o ha vuelto
 * (CAP18-F02-AC06). Va al canal privado `private-player.{id}` del OTRO jugador, decidido por el servidor; la carga mínima
 * `{ matchId, away, secondsLeft }` no lleva nada de la partida.
 */
class RivalPresenceChanged implements ShouldBroadcast, ShouldDispatchAfterCommit
{
    use Dispatchable, InteractsWithSockets;

    public function __construct(
        public readonly int $toId,
        public readonly int $matchId,
        public readonly bool $away,
        public readonly int $secondsLeft = 0,
    ) {}

    public function broadcastOn(): PrivateChannel
    {
        return new PrivateChannel('player.'.$this->toId);
    }

    public function broadcastAs(): string
    {
        return 'RivalPresenceChanged';
    }

    /** @return array{matchId: int, away: bool, secondsLeft: int} */
    public function broadcastWith(): array
    {
        return ['matchId' => $this->matchId, 'away' => $this->away, 'secondsLeft' => $this->secondsLeft];
    }
}
