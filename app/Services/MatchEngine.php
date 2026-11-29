<?php

namespace App\Services;

use App\Exceptions\MatchEngineFailed;
use Symfony\Component\Process\Exception\ProcessTimedOutException;
use Symfony\Component\Process\Process;

/**
 * Ejecuta el motor de combate (JavaScript) con Node (ADR-0006, OT-008). Una ejecución por petición,
 * con el tiempo máximo de OT-007. Devuelve el JSON del script; un fallo o un tiempo agotado lanza MatchEngineFailed.
 */
class MatchEngine
{
    /**
     * @param  array<int, array<string, mixed>>  $snapshot
     * @param  array<int, string>  $playerDeck
     * @return array<string, mixed> `{state, events, view, legalActions, over}`
     */
    public function create(array $snapshot, array $playerDeck, string $difficulty, int $seed): array
    {
        return $this->run(['op' => 'create', 'snapshot' => $snapshot, 'playerDeck' => $playerDeck, 'difficulty' => $difficulty, 'seed' => $seed]);
    }

    /**
     * @param  array<int, array<string, mixed>>  $snapshot
     * @param  array<string, mixed>  $state
     * @param  array<string, mixed>  $action
     * @return array<string, mixed> `{state, events, view, legalActions, over}` o `{error}`
     */
    public function act(array $snapshot, array $state, array $action, string $difficulty): array
    {
        return $this->run(['op' => 'act', 'snapshot' => $snapshot, 'state' => $state, 'action' => $action, 'difficulty' => $difficulty]);
    }

    /** @param  array<string, mixed>  $request */
    private function run(array $request): array
    {
        $process = new Process(
            [config('stramers.engine.node'), base_path('resources/js/Game/server/cli.js')],
            base_path(),
            null,
            json_encode($request),
            (float) config('stramers.engine.timeout'),
        );

        try {
            $process->run();
        } catch (ProcessTimedOutException) {
            throw new MatchEngineFailed('El motor de combate ha superado el tiempo máximo.');
        }

        $output = json_decode($process->getOutput(), true);
        if (! $process->isSuccessful() || ! is_array($output)) {
            throw new MatchEngineFailed('El motor de combate ha fallado: '.trim($process->getErrorOutput()));
        }

        return $output;
    }
}
