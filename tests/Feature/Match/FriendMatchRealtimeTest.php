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
 * La acción del rival en tiempo real (v0.3/07, ADR-0008): cuando un jugador actúa, el servidor difunde al canal privado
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
            // Carga mínima: seq, pasos, acciones legales del rival y plazo del turno (las que el servidor guardó para su canal).
            $this->assertSame(['matchId', 'seq', 'steps', 'legalActions', 'turnEndsIn'], array_keys($payload));
            $this->assertSame(['events', 'view'], array_keys($payload['steps'][0]));
            $this->assertSame('MatchAdvanced', $event->broadcastAs());
            $this->assertLessThan(MatchAdvanced::MAX_BYTES, MatchAdvanced::encodedSize($event->toId, $payload));
            $this->assertSame($payload['legalActions'], $match->fresh()->last_response['channels'][1 - $channel]['legalActions']);

            return true;
        });
    }

    /** Deja a `$channel` con el turno, 10 bits y esa mano, y la respuesta guardada de cada canal coherente con el estado. */
    private function tableFor(GameMatch $match, int $channel, array $hand): GameMatch
    {
        $state = $match->state;
        $state['nextUid'] = 1000;
        $state['cur'] = $channel;
        $state['channels'][$channel]['bits'] = 10;
        $state['channels'][$channel]['maxBits'] = 10;
        $state['channels'][$channel]['hand'] = array_map(fn ($slug, $i) => ['cid' => 800 + $i, 'id' => $slug], $hand, array_keys($hand));
        $match->state = $state;
        $engine = app(MatchEngine::class);
        $match->last_response = ['seq' => $match->seq, 'actor' => 1 - $channel, 'channels' => array_map(
            fn ($c) => ['seq' => $match->seq] + ($v = $engine->view($match->catalog_snapshot, $state, $c)) + ['events' => []],
            [0, 1]
        )];
        $match->save();

        return $match->fresh();
    }

    public function test_ca_p18_f02_a_c02_las_cartas_que_roba_o_quema_quien_actua_no_se_dicen_al_rival(): void
    {
        // ElMillor (Slots) da una carta a quien lo juega: la roba, o la quema con la mano llena. El rival no ve cuál.
        foreach (['draw' => ['millor'], 'burn' => ['millor', ...array_fill(0, 8, 'streamer')]] as $type => $hand) {
            Event::fake([MatchAdvanced::class]);
            [$match, $active] = $this->friendMatch();
            $channel = $match->channelOf($active);
            $match = $this->tableFor($match, $channel, $hand);
            $own = $match->last_response['channels'][$channel]['view']['channels'][$channel]['hand'];
            $this->assertSame('millor', $own[0]['id']);

            $this->act($active, $match, 1, ['type' => 'play', 'handIndex' => 0, 'targets' => []])->assertOk();

            Event::assertDispatched(MatchAdvanced::class, function (MatchAdvanced $event) use ($channel, $type) {
                $events = $event->broadcastWith()['steps'][0]['events'];
                $hidden = array_values(array_filter($events, fn ($e) => $e['type'] === $type && $e['channel'] === $channel));
                $this->assertNotEmpty($hidden, "La acción debe generar un evento {$type} de quien actúa.");
                foreach ($hidden as $e) {
                    $this->assertNull($e['card'], 'La carta que roba o quema quien actuó no sale.');
                }
                foreach ($events as $e) {
                    if ($e['type'] === 'effect' && array_key_exists('gained', $e)) {
                        $this->assertNull($e['gained'], 'Ni la que gana con Slots.');
                    }
                }

                return true;
            });
        }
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

    public function test_ca_p18_f02_a_c02_el_limite_se_mide_sobre_el_cuerpo_enviado_a_reverb_no_sobre_el_json_simple(): void
    {
        $make = fn (string $filler) => new MatchAdvanced(7, 3, 9, [['events' => [], 'view' => ['filler' => $filler]]], [['type' => 'endTurn']]);
        $size = fn (string $filler) => MatchAdvanced::encodedSize(7, ['matchId' => 3, 'seq' => 9, 'steps' => [['events' => [], 'view' => ['filler' => $filler]]], 'legalActions' => [['type' => 'endTurn']], 'turnEndsIn' => null]);

        // Frontera exacta con texto llano: en el límite viaja entero, un byte más y se recorta.
        $fits = str_repeat('x', MatchAdvanced::MAX_BYTES - $size(''));
        $this->assertSame(MatchAdvanced::MAX_BYTES, $size($fits));
        $this->assertCount(1, $make($fits)->broadcastWith()['steps']);
        $this->assertSame(['matchId' => 3, 'seq' => 9, 'steps' => [], 'legalActions' => [], 'turnEndsIn' => null], $make($fits.'x')->broadcastWith());

        // Con comillas el cuerpo crece el doble que el JSON simple: la carga real (steps de partidas) las lleva a miles. Con el
        // JSON a secas por debajo del límite antiguo (8 500), el cuerpo enviado ya pasa de 10 000 y debe recortarse.
        $quotes = str_repeat('"', 2400);
        $simple = strlen(json_encode(['matchId' => 3, 'seq' => 9, 'steps' => [['events' => [], 'view' => ['filler' => $quotes]]], 'legalActions' => [['type' => 'endTurn']], 'turnEndsIn' => null]));
        $this->assertLessThan(8500, $simple);
        $this->assertGreaterThan(MatchAdvanced::MAX_BYTES, $size($quotes));
        $this->assertSame([], $make($quotes)->broadcastWith()['steps']);
    }

    public function test_ca_p18_f02_a_c02_si_falla_la_difusion_quien_actua_recibe_su_respuesta_y_la_partida_avanza(): void
    {
        // La acción no depende del websocket (ni de la cola): un fallo al despachar no tumba la respuesta HTTP.
        Event::listen(MatchAdvanced::class, fn () => throw new \RuntimeException('Reverb caído'));
        [$match, $active] = $this->friendMatch();

        $this->act($active, $match, 1, ['type' => 'endTurn'])->assertOk()->assertJsonPath('seq', 1);

        $this->assertSame(1, $match->fresh()->seq);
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
        $this->act($solo, $ai, 1, ['type' => 'endTurn'])->assertOk();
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
