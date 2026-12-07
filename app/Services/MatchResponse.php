<?php

namespace App\Services;

/**
 * Lo que ve el navegador tras una acción: único lugar donde se decide qué sale del resultado del motor.
 * `steps` lleva un `{ events, view }` por cada acción de la IA (CAP11-F01-AC15). Si la respuesta pasa de 64 KB,
 * se omiten los `view` intermedios y solo van los eventos (GAP-035). `initialView` (solo con `seq` 0 y empezando la IA) es lo que
 * el jugador veía antes de ese primer turno.
 */
class MatchResponse
{
    public const MAX_BYTES = 65536;

    /** Margen para lo que MatchService añade después al terminar la partida (`achievements`, `xp`, `levelUp`, `reward`). */
    public const END_RESERVE_BYTES = 4096;

    /**
     * @param  array<string, mixed>  $result
     * @return array<string, mixed>
     */
    public static function build(int $seq, array $result): array
    {
        $response = [
            'seq' => $seq,
            'events' => $result['events'],
            'steps' => $result['steps'] ?? [],
            'view' => $result['view'],
            'legalActions' => $result['legalActions'],
            'over' => $result['over'],
        ];

        // Solo la partida nueva en la que empieza la IA: el estado visible previo a su primer turno (CAP11-F01-AC16).
        if (isset($result['initialView'])) {
            $response['initialView'] = $result['initialView'];
        }

        // Solo el tutorial: cuántos pasos lleva hechos, cuántos hay y si ha terminado.
        if (isset($result['tutorial'])) {
            $response['tutorial'] = $result['tutorial'];
        }

        if (strlen(json_encode($response)) > self::MAX_BYTES - self::END_RESERVE_BYTES) {
            $response['steps'] = array_map(fn (array $step) => ['events' => $step['events']], $response['steps']);
            unset($response['initialView']); // sin `view` en los pasos no hay reproducción: se abre en el estado final (GAP-066)
        }

        return $response;
    }

    /**
     * Partida entre amigos: se guarda lo que ve cada canal, `actor` es quien hizo la última acción (su reintento recibe su
     * respuesta) y nunca se mezclan las vistas: cada jugador solo recibe la de su canal (ADR-0008, CAP18-F02-AC01).
     *
     * @param  array<string, mixed>  $result  lo que devuelve el motor: lo del canal `$channel` y, en `rival`, lo del otro
     * @return array<string, mixed>
     */
    public static function friend(int $seq, array $result, int $channel): array
    {
        $rival = $result['rival'];
        unset($result['rival']);

        return [
            'seq' => $seq,
            'actor' => $channel,
            'channels' => [$channel => self::build($seq, $result), 1 - $channel => self::build($seq, $rival)],
        ];
    }

    /**
     * Lo último que ve el canal: en una partida contra la IA, la respuesta guardada; en una de amigos, la de su canal.
     *
     * @param  array<string, mixed>  $last
     * @return array<string, mixed>
     */
    public static function forChannel(array $last, int $channel): array
    {
        return isset($last['channels']) ? $last['channels'][$channel] : $last;
    }
}
