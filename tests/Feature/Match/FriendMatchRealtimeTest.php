<?php

namespace Tests\Feature\Match;

use App\Events\MatchAdvanced;
use App\Models\GameMatch;
use App\Models\User;
use App\Services\FriendMatchStarter;
use App\Services\MatchEngine;
use App\Services\MatchService;
use Database\Seeders\CardSeeder;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Inertia\Inertia;
use Tests\Feature\Friends\Concerns\BuildsInvitations;
use Tests\Feature\Match\Concerns\BuildsMatchTables;
use Tests\TestCase;

/**
 * La jugada del rival en tiempo real (v0.3/07, ADR-0008): cuando un jugador actúa, el servidor difunde al canal privado
 * del OTRO los pasos de esa acción ya filtrados para él. Corre con el Node real; el websocket (Reverb) queda simulado con
 * `Event::fake` / `Event::listen` (pendiente de integración: Reverb real y dos navegadores).
 */
class FriendMatchRealtimeTest extends TestCase
{
    use BuildsInvitations;
    use BuildsMatchTables;
    use RefreshDatabase;

    private const HIDDEN_KEYS = ['seed', 'rng', 'deck', 'deckIds', 'catalog_snapshot', 'state'];

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CardSeeder::class);
        RateLimiter::clear('match-actions');
    }

    /** @return array{0: GameMatch, 1: User, 2: User} la partida, quien tiene el turno y quien espera */
    private function friendMatch(): array
    {
        [$a, $b] = [$this->player(), $this->player()];
        $match = app(FriendMatchStarter::class)->start($a, $a->selectedDeck, $b, $b->selectedDeck, $this->invitationBetween($a, $b))->fresh();

        return $match->state['cur'] === 0 ? [$match, $a, $b] : [$match, $b, $a];
    }

    public function test_ca_p18_f02_a_c02_accion_emite_match_advanced_filtrado_para_el_rival(): void
    {
        Event::fake([MatchAdvanced::class]);
        [$match, $active, $waiting] = $this->friendMatch();
        $channel = $match->channelOf($active);
        $activeHand = array_column($match->state['channels'][$channel]['hand'], 'cid');

        $this->act($active, $match, 1, ['type' => 'endTurn'])->assertOk();

        Event::assertDispatchedTimes(MatchAdvanced::class, 1);
        Event::assertDispatched(MatchAdvanced::class, function (MatchAdvanced $event) use ($match, $waiting, $active, $channel, $activeHand) {
            $this->assertSame('private-player.'.$waiting->id, $event->broadcastOn()->name);
            $this->assertNotSame('private-player.'.$active->id, $event->broadcastOn()->name);
            $payload = $event->broadcastWith();
            $this->assertSame($match->id, $payload['matchId']);
            $this->assertSame(1, $payload['seq']);
            $this->assertCount(1, $payload['steps']);
            $view = $payload['steps'][0]['view'];
            // Es el estado visible del rival: su mano sí, la de quien actuó no.
            $this->assertArrayHasKey('hand', $view['channels'][1 - $channel]);
            $this->assertArrayNotHasKey('hand', $view['channels'][$channel]);
            $json = json_encode($payload);
            foreach ($activeHand as $cid) {
                $this->assertStringNotContainsString("\"cid\":{$cid},", $json, 'Nunca la mano de quien actuó.');
            }
            foreach (self::HIDDEN_KEYS as $key) {
                $this->assertStringNotContainsString("\"{$key}\":", $json);
            }
            foreach ($match->state['seed'] as $word) {
                $this->assertStringNotContainsString((string) $word, $json);
            }
            // Lo que roba quien actuó (al empezar su turno el rival, lo suyo) viaja filtrado: el rival ve su propia carta.
            $this->assertSame($payload['legalActions'], $match->fresh()->last_response['channels'][1 - $channel]['legalActions']);

            return true;
        });
    }

    public function test_ca_p18_f02_a_c02_la_carga_es_minima_y_no_lleva_nada_mas_que_seq_pasos_y_acciones(): void
    {
        Event::fake([MatchAdvanced::class]);
        [$match, $active] = $this->friendMatch();

        $this->act($active, $match, 1, ['type' => 'endTurn'])->assertOk();

        Event::assertDispatched(MatchAdvanced::class, function (MatchAdvanced $event) {
            $payload = $event->broadcastWith();
            $this->assertSame(['matchId', 'seq', 'steps', 'legalActions'], array_keys($payload));
            $this->assertSame(['events', 'view'], array_keys($payload['steps'][0]));
            $this->assertSame('MatchAdvanced', $event->broadcastAs());
            $this->assertLessThan(MatchAdvanced::MAX_BYTES, strlen(json_encode($payload)));

            return true;
        });
    }

    public function test_ca_p18_f02_a_c02_los_eventos_de_cartas_robadas_no_dicen_cual_es_para_el_rival(): void
    {
        Event::fake([MatchAdvanced::class]);
        [$match, $active, $waiting] = $this->friendMatch();
        $channel = $match->channelOf($active);

        // Pasa el turno: el rival roba al empezar el suyo (lo ve él), y quien actuó no roba nada.
        $this->act($active, $match, 1, ['type' => 'endTurn'])->assertOk();

        Event::assertDispatched(MatchAdvanced::class, function (MatchAdvanced $event) use ($channel) {
            foreach ($event->broadcastWith()['steps'][0]['events'] as $e) {
                if (in_array($e['type'], ['draw', 'burn'], true) && $e['channel'] === $channel) {
                    $this->assertNull($e['card'], 'La carta que roba o quema quien actuó no sale.');
                }
            }

            return true;
        });
    }

    public function test_ca_p18_f02_a_c02_el_canal_lo_decide_el_servidor_y_no_hay_difusion_si_la_accion_falla(): void
    {
        Event::fake([MatchAdvanced::class]);
        [$match, $active, $waiting] = $this->friendMatch();

        $this->act($waiting, $match, 1, ['type' => 'endTurn'])->assertStatus(409); // fuera de turno
        $this->act($active, $match, 1, ['type' => 'play', 'handIndex' => 99, 'targets' => []])->assertStatus(422);
        $this->act($active, $match, 5, ['type' => 'endTurn'])->assertStatus(409); // seq futuro
        Event::assertNotDispatched(MatchAdvanced::class);

        $this->act($active, $match, 1, ['type' => 'endTurn'])->assertOk();
        $this->act($active, $match, 1, ['type' => 'endTurn'])->assertOk(); // reintento: misma respuesta, sin segunda difusión
        Event::assertDispatchedTimes(MatchAdvanced::class, 1);
    }

    public function test_ca_p18_f02_a_c02_cada_accion_difunde_con_su_seq_y_en_orden(): void
    {
        Event::fake([MatchAdvanced::class]);
        [$match, $active, $waiting] = $this->friendMatch();

        $this->act($active, $match, 1, ['type' => 'endTurn'])->assertOk();
        $this->act($waiting, $match, 2, ['type' => 'endTurn'])->assertOk();
        $this->act($active, $match, 3, ['type' => 'endTurn'])->assertOk();

        $sent = Event::dispatched(MatchAdvanced::class)->map(fn (array $args) => [$args[0]->broadcastOn()->name, $args[0]->broadcastWith()['seq']])->all();
        $this->assertSame([['private-player.'.$waiting->id, 1], ['private-player.'.$active->id, 2], ['private-player.'.$waiting->id, 3]], $sent);
    }

    public function test_ca_p18_f02_a_c02_el_fin_de_partida_llega_al_rival_con_su_resultado(): void
    {
        Event::fake([MatchAdvanced::class]);
        [$match, $active, $waiting] = $this->friendMatch();
        $channel = $match->channelOf($active);
        $state = $match->state;
        $state['nextUid'] = 1000;
        $state['channels'][$channel]['board'] = [$this->unit(901, 'streamer', 5, 5)];
        $state['channels'][1 - $channel]['board'] = [];
        $state['channels'][1 - $channel]['viewers'] = 3;
        $match->state = $state;
        $engine = app(MatchEngine::class);
        $views = [$channel => $engine->view($match->catalog_snapshot, $state, $channel), 1 - $channel => $engine->view($match->catalog_snapshot, $state, 1 - $channel)];
        $match->last_response = ['seq' => 0, 'actor' => 0, 'channels' => array_map(fn ($v) => ['seq' => 0, 'events' => [], 'view' => $v['view'], 'legalActions' => $v['legalActions'], 'over' => null], $views)];
        $match->save();

        $this->act($active, $match, 1, ['type' => 'attack', 'attacker' => 901, 'target' => 'face'])->assertOk();

        Event::assertDispatched(MatchAdvanced::class, function (MatchAdvanced $event) {
            $payload = $event->broadcastWith();
            $this->assertSame('lose', $payload['steps'][0]['view']['over']);
            $this->assertSame([], $payload['legalActions']);

            return true;
        });
    }

    public function test_ca_p18_f02_a_c02_si_la_carga_pasa_del_limite_viaja_sin_pasos_y_el_rival_se_resincroniza(): void
    {
        $event = new MatchAdvanced(7, 3, 9, [['events' => [], 'view' => ['filler' => str_repeat('x', MatchAdvanced::MAX_BYTES)]]], [['type' => 'endTurn']]);

        $this->assertSame(['matchId' => 3, 'seq' => 9, 'steps' => [], 'legalActions' => []], $event->broadcastWith());
    }

    public function test_ca_p18_f02_a_c02_match_advanced_se_difunde_despues_del_commit(): void
    {
        $this->assertContains(ShouldBroadcast::class, class_implements(MatchAdvanced::class));
        $this->assertContains(ShouldDispatchAfterCommit::class, class_implements(MatchAdvanced::class));

        // Listener real: si la acción corre dentro de una transacción de quien la llama, el aviso espera a su commit.
        $levels = [];
        Event::listen(MatchAdvanced::class, function () use (&$levels) {
            $levels[] = DB::transactionLevel();
        });
        [$match, $active] = $this->friendMatch();
        $channel = $match->channelOf($active);

        $result = DB::transaction(function () use ($match, $channel, &$levels) {
            $result = app(MatchService::class)->act($match, 1, ['type' => 'endTurn'], $channel);
            $this->assertSame([], $levels, 'Dentro de la transacción todavía no se ha difundido nada.');

            return $result;
        });

        $this->assertSame(200, $result[0]);
        $this->assertSame([1], $levels, 'Se difunde ya fuera de la transacción de la acción (nivel de la prueba).');
    }

    public function test_ad_r_0008_la_partida_contra_la_ia_no_difunde(): void
    {
        // Partida contra la IA: no hay rival humano, no se difunde nada.
        Event::fake([MatchAdvanced::class]);
        $solo = $this->player();
        $ai = $this->start($solo);
        $first = $this->act($solo, $ai, 1, ['type' => 'endTurn']);
        $this->assertContains($first->status(), [200, 409]);
        Event::assertNotDispatched(MatchAdvanced::class);
    }

    public function test_ca_p18_f02_a_c02_la_pantalla_sabe_mi_canal_y_la_resincronizacion_devuelve_solo_mi_estado_visible(): void
    {
        [$match, $active, $waiting] = $this->friendMatch();
        $this->act($active, $match, 1, ['type' => 'endTurn'])->assertOk();
        $channel = $match->channelOf($waiting);

        $this->actingAs($waiting)->get("/partidas/{$match->id}")->assertInertia(fn ($page) => $page
            ->where('channel', $channel)->where('friend', true)->where('rivalNick', $active->nick));

        // Recarga parcial (la resincronización del navegador): solo seq, view y legalActions, los del que pregunta.
        $response = $this->actingAs($waiting)->get("/partidas/{$match->id}", [
            'X-Inertia' => 'true',
            'X-Inertia-Version' => Inertia::getVersion(),
            'X-Inertia-Partial-Component' => 'Match/Play',
            'X-Inertia-Partial-Data' => 'seq,view,legalActions',
        ])->assertOk();
        $props = $response->json('props');
        $this->assertSame(1, $props['seq']);
        $this->assertArrayHasKey('hand', $props['view']['channels'][$channel]);
        $this->assertArrayNotHasKey('hand', $props['view']['channels'][1 - $channel]);
        $this->assertContains(['type' => 'endTurn'], $props['legalActions']);
        $this->assertArrayNotHasKey('matchId', $props);
        foreach (self::HIDDEN_KEYS as $key) {
            $this->assertStringNotContainsString("\"{$key}\":", json_encode($props));
        }
    }
}
