<?php

namespace Tests\Feature\Match;

use App\Enums\MatchStatus;
use App\Models\GameMatch;
use App\Services\MatchEngine;
use App\Services\MatchResponse;
use Closure;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Match\Concerns\BuildsTurnTimeouts;
use Tests\TestCase;

/** Motor que, una sola vez, deja correr algo (la jugada de otro jugador) justo cuando el vencimiento ya ha leído la partida. */
class RacingEngine extends MatchEngine
{
    public ?Closure $beforeActAs = null;

    public ?Closure $beforeForfeit = null;

    public int $actAsCalls = 0;

    public function actAs(array $snapshot, array $state, array $action, int $channel): array
    {
        $this->actAsCalls++;
        if ($hook = $this->beforeActAs) {
            $this->beforeActAs = null;
            $hook();
        }

        return parent::actAs($snapshot, $state, $action, $channel);
    }

    public function forfeit(array $snapshot, array $state, int $loser): array
    {
        if ($hook = $this->beforeForfeit) {
            $this->beforeForfeit = null;
            $hook();
        }

        return parent::forfeit($snapshot, $state, $loser);
    }
}

/**
 * Carrera entre el vencimiento del turno y la acción del jugador (v0.3/08, CAP18-F02-AC04 y AC05, GAP-053): el UPDATE condicional
 * de uno de los dos no afecta a ninguna fila y se vuelve a leer. Corre con el Node real; la concurrencia se simula metiendo la
 * jugada del jugador dentro del motor, entre la lectura y el guardado (no hay dos procesos: pendiente de integración).
 */
class TurnTimeoutRaceTest extends TestCase
{
    use BuildsTurnTimeouts;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpTurnTime();
    }

    protected function tearDown(): void
    {
        $this->tearDownTurnTime();
        parent::tearDown();
    }

    /** Lo que guardaría `MatchService::act` si el jugador del canal `$channel` jugara su carta ahora (mismo turno, mismo plazo). */
    private function playerPlays(int $matchId, int $channel): void
    {
        $match = GameMatch::findOrFail($matchId);
        $result = (new MatchEngine)->actAs($match->catalog_snapshot, $match->state, ['type' => 'play', 'handIndex' => 0, 'targets' => []], $channel);
        GameMatch::whereKey($matchId)->where('seq', $match->seq)->update([
            'seq' => $match->seq + 1,
            'state' => json_encode($result['state']),
            'last_response' => json_encode(MatchResponse::friend($match->seq + 1, $result, $channel)),
            "timeouts_{$channel}" => 0,
        ]);
    }

    /** @return array{0: GameMatch, 1: int, 2: RacingEngine} partida con el turno de `$channel` y una carta que jugar */
    private function racingMatch(): array
    {
        [$match, $active] = $this->friendMatch();
        $channel = $match->channelOf($active);
        $match = $this->tableFor($match, $channel, ['streamer']);
        $this->app->instance(MatchEngine::class, $engine = new RacingEngine);

        return [$match, $channel, $engine];
    }

    public function test_ca_p18_f02_a_c04_si_el_jugador_juega_justo_antes_de_guardar_se_relee_y_el_turno_pasa_una_vez(): void
    {
        [$match, $channel, $engine] = $this->racingMatch();
        $engine->beforeActAs = fn () => $this->playerPlays($match->id, $channel);

        $this->expire($match);

        $fresh = $match->fresh();
        $this->assertSame(2, $fresh->seq); // su jugada (1) y el vencimiento sobre el estado nuevo (2)
        $this->assertSame(2, $engine->actAsCalls); // el primer intento se descartó y se repitió con lo releído
        $this->assertSame(1 - $channel, $fresh->state['cur']);
        $this->assertSame(1, $fresh->{"timeouts_{$channel}"}); // un solo turno agotado, no dos
        $this->assertSame(1, count($fresh->state['channels'][$channel]['board'])); // y su jugada no se perdió
    }

    public function test_ca_p18_f02_a_c05_el_tercer_agotado_no_cierra_si_el_jugador_actuo_entretanto(): void
    {
        [$match, $channel, $engine] = $this->racingMatch();
        GameMatch::whereKey($match->id)->update(["timeouts_{$channel}" => 2]);
        $engine->beforeForfeit = fn () => $this->playerPlays($match->id, $channel); // actúa: contador a 0 y `seq` nuevo

        $this->expire($match);

        $fresh = $match->fresh();
        $this->assertSame(MatchStatus::Started, $fresh->status);
        $this->assertNull($fresh->result);
        $this->assertSame(1, $fresh->{"timeouts_{$channel}"}); // un agotado, no el tercero
        $this->assertSame(1 - $channel, $fresh->state['cur']); // el turno sí pasó
    }

    public function test_ca_p18_f02_a_c05_el_cierre_exige_que_el_contador_siga_siendo_el_esperado(): void
    {
        // Solo el contador cambia (el `seq` no): la condición `timeouts_N = count - 1` es lo único que protege el cierre.
        [$match, $channel, $engine] = $this->racingMatch();
        GameMatch::whereKey($match->id)->update(["timeouts_{$channel}" => 2]);
        $engine->beforeForfeit = fn () => GameMatch::whereKey($match->id)->update(["timeouts_{$channel}" => 0]);

        $this->expire($match);

        $fresh = $match->fresh();
        $this->assertSame(MatchStatus::Started, $fresh->status);
        $this->assertSame(1, $fresh->{"timeouts_{$channel}"});
    }
}
