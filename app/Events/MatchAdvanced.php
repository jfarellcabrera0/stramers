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
 * Carga mínima `{ matchId, seq, steps, legalActions }` (GAP-050); si el cuerpo que se envía a Reverb pasa de `MAX_BYTES` viaja
 * sin pasos y el navegador se resincroniza con `GET /partidas/{match}` (Reverb rechaza peticiones de más de 10 000 bytes).
 */
class MatchAdvanced implements ShouldBroadcast, ShouldDispatchAfterCommit
{
    use Dispatchable, InteractsWithSockets;

    /**
     * Tamaño máximo del CUERPO ya codificado que recibe Reverb (`{name, data, channels}` con `data` como cadena JSON: las comillas
     * se escapan dos veces). Su `max_request_size` (10 000, `config/reverb.php`) cuenta además las cabeceras HTTP y la firma
     * (~450 bytes): 10 000 - 450 = 9 550, y se deja margen hasta 9 000.
     */
    public const MAX_BYTES = 9000;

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
        public readonly ?int $turnEndsAt = null,
    ) {}

    public function broadcastOn(): PrivateChannel
    {
        return new PrivateChannel('player.'.$this->toId);
    }

    public function broadcastAs(): string
    {
        return 'MatchAdvanced';
    }

    /**
     * `turnEndsIn` son los milisegundos que quedan del turno según el reloj del SERVIDOR al publicar (null si no hay plazo): el
     * navegador no usa su propio reloj para el plazo (GAP-053).
     *
     * @return array{matchId: int, seq: int, steps: array<int, mixed>, legalActions: array<int, mixed>, turnEndsIn: int|null}
     */
    public function broadcastWith(): array
    {
        $payload = [
            'matchId' => $this->matchId, 'seq' => $this->seq, 'steps' => $this->steps, 'legalActions' => $this->legalActions,
            'turnEndsIn' => $this->turnEndsAt === null ? null : max(0, $this->turnEndsAt - now()->getTimestampMs()),
        ];

        if (self::encodedSize($this->toId, $payload) > self::MAX_BYTES) {
            $payload['steps'] = [];
            $payload['legalActions'] = [];
        }

        return $payload;
    }

    /**
     * Bytes del cuerpo que el difusor envía a Reverb para esta carga (no el JSON de la carga a secas: `data` va como cadena
     * dentro del sobre y se escapa otra vez).
     *
     * @param  array<string, mixed>  $payload
     */
    public static function encodedSize(int $toId, array $payload): int
    {
        return strlen((string) json_encode(['name' => 'MatchAdvanced', 'data' => json_encode($payload), 'channels' => ['private-player.'.$toId]]));
    }
}
