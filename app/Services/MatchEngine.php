<?php

namespace App\Services;

use App\Exceptions\MatchEngineFailed;
use Symfony\Component\Process\Exception\ExceptionInterface;
use Symfony\Component\Process\Exception\ProcessTimedOutException;
use Symfony\Component\Process\Process;

/**
 * Ejecuta el motor de combate (JavaScript) con Node (ADR-0006, OT-008). Una ejecución por petición,
 * con el tiempo máximo de OT-007. Devuelve el JSON del script; un fallo, un tiempo agotado o una salida
 * sin las claves esperadas lanza MatchEngineFailed.
 */
class MatchEngine
{
    private const RESPONSE_KEYS = ['state', 'events', 'view', 'legalActions', 'over'];

    /**
     * @param  array<int, array<string, mixed>>  $snapshot
     * @param  array<int, string>  $playerDeck
     * @return array<string, mixed> `{state, events, view, legalActions, over}`
     */
    public function create(array $snapshot, array $playerDeck, string $difficulty, string $seed): array
    {
        return $this->run(['op' => 'create', 'snapshot' => $snapshot, 'playerDeck' => $playerDeck, 'difficulty' => $difficulty, 'seed' => $seed, 'experiments' => $this->experiments()]);
    }

    /**
     * Partida de tutorial (v0.4/07): mazos y semilla fijos, empieza el jugador y el motor solo acepta la acción del paso actual.
     *
     * @param  array<int, array<string, mixed>>  $snapshot
     * @param  array<int, string>  $playerDeck
     * @param  array<int, string>  $aiDeck
     * @return array<string, mixed> `{state, events, view, legalActions, over, tutorial}`
     */
    public function createTutorial(array $snapshot, array $playerDeck, array $aiDeck, string $seed): array
    {
        return $this->run(['op' => 'create', 'tutorial' => true, 'snapshot' => $snapshot, 'playerDeck' => $playerDeck, 'aiDeck' => $aiDeck, 'difficulty' => 'normal', 'seed' => $seed]);
    }

    /**
     * Partida entre dos personas: sin IA. Devuelve lo que ve el canal 0 y, en `rival`, lo que ve el canal 1.
     *
     * @param  array<int, array<string, mixed>>  $snapshot
     * @param  array{0: array<int, string>, 1: array<int, string>}  $decks  mazo del canal 0 y del canal 1
     * @return array<string, mixed> `{state, events, view, legalActions, over, rival}`
     */
    public function createFriend(array $snapshot, array $decks, string $seed): array
    {
        return $this->withRival($this->run(['op' => 'create', 'snapshot' => $snapshot, 'decks' => array_values($decks), 'seed' => $seed, 'experiments' => $this->experiments()]));
    }

    /** Interruptores de los experimentos al crear una partida (CAP19, OQ-023): se fijan en el estado y no cambian a mitad de partida. */
    private function experiments(): array
    {
        return ['stage' => (bool) config('stramers.experiments.stage')];
    }

    /**
     * Acción del jugador en la partida contra la IA (canal 0, que juega después la IA).
     *
     * @param  array<int, array<string, mixed>>  $snapshot
     * @param  array<string, mixed>  $state
     * @param  array<string, mixed>  $action
     * @return array<string, mixed> `{state, events, view, legalActions, over}` o `{error}`
     */
    public function act(array $snapshot, array $state, array $action, string $difficulty): array
    {
        return $this->run(['op' => 'act', 'snapshot' => $snapshot, 'state' => $state, 'action' => $action, 'difficulty' => $difficulty]);
    }

    /**
     * Acción en una partida entre dos personas: `$channel` es el canal de quien actúa; si no tiene el turno el motor
     * responde `{error: 'not_your_turn'}`. No juega la IA.
     *
     * @param  array<int, array<string, mixed>>  $snapshot
     * @param  array<string, mixed>  $state
     * @param  array<string, mixed>  $action
     * @return array<string, mixed> `{state, events, view, legalActions, over, rival}` o `{error}`
     */
    public function actAs(array $snapshot, array $state, array $action, int $channel): array
    {
        return $this->withRival($this->run(['op' => 'act', 'snapshot' => $snapshot, 'state' => $state, 'action' => $action, 'difficulty' => 'normal', 'channel' => $channel]));
    }

    /**
     * Abandono (CAP18-F02-AC06): `$loser` pierde. Devuelve lo del canal que se queda (el que gana) y, en `rival`, lo de quien abandona.
     * Si la partida ya había terminado responde `{error: 'match_over'}`.
     *
     * @param  array<int, array<string, mixed>>  $snapshot
     * @param  array<string, mixed>  $state
     * @return array<string, mixed>
     */
    public function forfeit(array $snapshot, array $state, int $loser): array
    {
        return $this->withRival($this->run(['op' => 'forfeit', 'snapshot' => $snapshot, 'state' => $state, 'channel' => $loser]));
    }

    /**
     * En una partida entre dos personas la respuesta lleva `rival` (lo que ve el otro canal); sin él se rechaza aquí, como
     * cualquier respuesta incompleta, y no más tarde con un error 500.
     *
     * @param  array<string, mixed>  $output
     * @return array<string, mixed>
     */
    private function withRival(array $output): array
    {
        if (! isset($output['error']) && ! is_array($output['rival'] ?? null)) {
            throw new MatchEngineFailed('El motor de combate ha devuelto una respuesta incompleta (falta lo del rival).');
        }

        return $output;
    }

    /**
     * Estado visible y acciones legales de un estado guardado, sin aplicar nada.
     *
     * @param  array<int, array<string, mixed>>  $snapshot
     * @param  array<string, mixed>  $state
     * @return array<string, mixed>
     */
    public function view(array $snapshot, array $state, int $channel = 0): array
    {
        return $this->run(['op' => 'view', 'snapshot' => $snapshot, 'state' => $state, 'channel' => $channel]);
    }

    /** @param  array<string, mixed>  $request */
    private function run(array $request): array
    {
        $process = new Process(
            [config('stramers.engine.node'), config('stramers.engine.script') ?: base_path('resources/js/Game/server/cli.js')],
            base_path(),
            $this->minimalEnvironment(),
            json_encode($request),
            (float) config('stramers.engine.timeout'),
        );

        try {
            $process->run();
        } catch (ProcessTimedOutException) {
            throw new MatchEngineFailed('El motor de combate ha superado el tiempo máximo.');
        } catch (ExceptionInterface $e) {
            throw new MatchEngineFailed('No se ha podido lanzar el motor de combate: '.$e->getMessage(), 0, $e);
        }

        $output = json_decode($process->getOutput(), true);
        if (! $process->isSuccessful() || ! is_array($output)) {
            throw new MatchEngineFailed('El motor de combate ha fallado: '.trim($process->getErrorOutput()));
        }
        // `create` no tiene error posible; `act` lo usa para las acciones ilegales.
        if ((in_array($request['op'], ['create', 'view'], true) && isset($output['error'])) || (! isset($output['error']) && array_diff(self::RESPONSE_KEYS, array_keys($output)) !== [])) {
            throw new MatchEngineFailed('El motor de combate ha devuelto una respuesta incompleta.');
        }

        return $output;
    }

    /**
     * Node no hereda APP_KEY, credenciales de la base de datos ni ninguna otra variable del servidor: solo PATH.
     *
     * @return array<string, string|false>
     */
    private function minimalEnvironment(): array
    {
        $names = array_unique([...array_keys(getenv()), ...array_keys($_ENV), ...array_keys($_SERVER)]);
        $env = array_fill_keys($names, false); // `false` quita la variable heredada
        $env['PATH'] = getenv('PATH') ?: '/usr/local/bin:/usr/bin:/bin';

        return $env;
    }
}
