<?php

namespace Tests\Feature\Match;

use App\Enums\MatchStatus;
use App\Events\MatchAdvanced;
use App\Models\GameMatch;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\Feature\Match\Concerns\BuildsTurnTimeouts;
use Tests\TestCase;

/**
 * Abandono por turnos agotados seguidos (v0.3/08, CAP18-F02-AC05, OQ-019, GAP-053): hora simulada y Node real. Cierra `MatchForfeit` (v0.3/09).
 */
class TurnTimeoutForfeitTest extends TestCase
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

    public function test_ca_p18_f02_a_c05_n_turnos_agotados_seguidos_pierde(): void
    {
        Event::fake([MatchAdvanced::class]);
        [$match, $active, $waiting] = $this->friendMatch();
        $loser = $match->channelOf($active);
        $coins = [$active->fresh()->coins, $waiting->fresh()->coins];

        $this->timeoutThenRivalPasses($match, $waiting);
        $this->timeoutThenRivalPasses($match, $waiting);
        $this->assertSame(MatchStatus::Started, $match->fresh()->status);
        $this->assertSame(2, $match->fresh()->{"timeouts_{$loser}"});
        Event::fake([MatchAdvanced::class]);

        $this->expire($match); // el tercero seguido

        $fresh = $match->fresh();
        $this->assertSame(MatchStatus::Finished, $fresh->status);
        $this->assertSame($loser === 0 ? 'lose' : 'win', $fresh->result); // el resultado guardado es el del canal 0
        $this->assertSame('forfeit', $fresh->state['overReason']);
        $this->assertNull($fresh->turn_ends_at);
        $this->assertNotNull($fresh->finished_at);
        Event::assertDispatchedTimes(MatchAdvanced::class, 2);
        Event::assertDispatched(MatchAdvanced::class, fn ($e) => $e->toId === $active->id && $e->broadcastWith()['steps'][0]['view']['over'] === 'lose'
            && $e->broadcastWith()['steps'][0]['view']['overReason'] === 'forfeit' && $e->broadcastWith()['legalActions'] === [] && $e->broadcastWith()['turnEndsIn'] === null);
        Event::assertDispatched(MatchAdvanced::class, fn ($e) => $e->toId === $waiting->id && $e->broadcastWith()['steps'][0]['view']['over'] === 'win');
        // Como cualquier partida entre amigos: sin monedas ni XP ni logros, y fuera de las válidas.
        $this->assertSame($coins, [$active->fresh()->coins, $waiting->fresh()->coins]);
        $this->assertSame(0, GameMatch::valid()->count());
        // Terminada: ni el vencimiento ni las acciones la cambian, y cada jugador ve su resultado al recargar.
        $this->expire($match);
        $this->act($waiting, $match, $fresh->seq + 1, ['type' => 'endTurn'])->assertStatus(409);
        $this->assertSame($fresh->seq, $match->fresh()->seq);
        $this->actingAs($waiting)->get("/partidas/{$match->id}")->assertInertia(fn ($page) => $page->where('view.over', 'win'));
    }

    public function test_ca_p18_f02_a_c05_la_accion_del_jugador_reinicia_el_contador(): void
    {
        [$match, $active, $waiting] = $this->friendMatch();
        $first = $match->channelOf($active);

        $this->timeoutThenRivalPasses($match, $waiting);
        $this->timeoutThenRivalPasses($match, $waiting);
        $this->assertSame(2, $match->fresh()->{"timeouts_{$first}"});

        $this->act($active, $match, $match->fresh()->seq + 1, ['type' => 'endTurn'])->assertOk(); // actúa: vuelve a cero
        $this->assertSame(0, $match->fresh()->{"timeouts_{$first}"});
        $this->act($waiting, $match, $match->fresh()->seq + 1, ['type' => 'endTurn'])->assertOk();

        $this->expire($match); // un agotado más NO es el tercero seguido
        $this->assertSame(MatchStatus::Started, $match->fresh()->status);
        $this->assertSame(1, $match->fresh()->{"timeouts_{$first}"});
    }

    public function test_ca_p18_f02_a_c05_el_numero_de_turnos_es_configurable(): void
    {
        config(['stramers.turn_timeouts_to_forfeit' => 1]);
        [$match] = $this->friendMatch();

        $this->expire($match);

        $this->assertSame(MatchStatus::Finished, $match->fresh()->status);
    }
}
