<?php

namespace App\Services;

/**
 * Lo que ve el navegador tras una acción: único lugar donde se decide qué sale del resultado del motor.
 * `steps` lleva un `{ events, view }` por cada acción de la IA (CAP11-F01-AC15). Si la respuesta pasa de 64 KB,
 * se omiten los `view` intermedios y solo van los eventos (GAP-035).
 */
class MatchResponse
{
    public const MAX_BYTES = 65536;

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

        if (strlen(json_encode($response)) > self::MAX_BYTES) {
            $response['steps'] = array_map(fn (array $step) => ['events' => $step['events']], $response['steps']);
        }

        return $response;
    }
}
