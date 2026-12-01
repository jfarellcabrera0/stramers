<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Un jugador ha actuado en una partida entre amigos: el rival recibe los pasos de esa acción por su canal privado
 * `private-player.{id}` (ADR-0008, CAP18-F02-AC02), después del commit y publicado por la cola.
 *
 * Seguridad: el servidor decide el canal (`$toId` es el id del rival, nunca un dato del navegador) y los `steps` son los del
 * `MatchResponse` del canal del rival, ya filtrados por el motor (`viewFor`/`filterEvents`): su mano, nunca la de quien
 * actuó, ni la semilla, ni el orden de los mazos, ni el estado del azar. Sin eventos de cliente (`whisper`).
 * Carga mínima `{ matchId, seq, steps, legalActions }` (GAP-050); si pasa de `MAX_BYTES` viaja sin pasos y el navegador
 * se resincroniza con `GET /partidas/{match}` (Reverb rechaza cuerpos de más de 10 000 bytes).
 */
class MatchAdvanced implements ShouldBroadcast, ShouldDispatchAfterCommit
{
    use Dispatchable, InteractsWithSockets;

    /** Por debajo del `max_request_size` de Reverb (10 000 bytes) con margen para el sobre del mensaje. */
    public const MAX_BYTES = 8500;

    /**
     * @param  array<int, array{events: array<int, array<string, mixed>>, view: array<string, mixed>}>  $steps
     * @param  array<int, array<string, mixed>>  $legalActions  las del rival (suyas: nada oculto)
     */
    public function __construct(
        public readonly int $toId,
        public readonly int $matchId,
        public readonly int $seq,
        public readonly array $steps,
        public readonly array $legalActions,
    ) {}

    public function broadcastOn(): PrivateChannel
    {
        return new PrivateChannel('player.'.$this->toId);
    }

    public function broadcastAs(): string
    {
        return 'MatchAdvanced';
    }

    /** @return array{matchId: int, seq: int, steps: array<int, mixed>, legalActions: array<int, mixed>} */
    public function broadcastWith(): array
    {
        $payload = ['matchId' => $this->matchId, 'seq' => $this->seq, 'steps' => $this->steps, 'legalActions' => $this->legalActions];

        if (strlen((string) json_encode($payload)) > self::MAX_BYTES) {
            $payload['steps'] = [];
            $payload['legalActions'] = [];
        }

        return $payload;
    }
}
