<?php

namespace Tests\Feature\Match;

use App\Enums\InvitationStatus;
use App\Enums\MatchStatus;
use App\Exceptions\MatchEngineFailed;
use App\Models\Friendship;
use App\Models\GameMatch;
use App\Models\MatchInvitation;
use App\Models\User;
use App\Services\MatchEngine;
use App\Services\MatchService;
use Database\Seeders\CardSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use InvalidArgumentException;
use Tests\Feature\Match\Concerns\BuildsMatchTables;
use Tests\TestCase;

/**
 * El motor con dos jugadores humanos (v0.3/06, ADR-0008): cada uno recibe solo su estado visible y solo actúa en su turno.
 * Todo corre con el Node real (`resources/js/Game/server/cli.js`). La partida entre amigos se crea aquí con el servicio:
 * la invitación aceptada se arma a mano (v0.3/05 la prueba de extremo a extremo) y el aviso al rival por websocket, de v0.3/07 (pendientes de integración).
 */
class FriendMatchEngineTest extends TestCase
{
    use BuildsMatchTables;
    use RefreshDatabase;

    private const HIDDEN_KEYS = ['seed', 'rng', 'deck', 'deckIds', 'catalog_snapshot', 'state'];

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CardSeeder::class);
        RateLimiter::clear('match-actions');
    }

    /** @return array{0: GameMatch, 1: User, 2: User} la partida y los jugadores de los canales 0 y 1 */
    private function friendMatch(): array
    {
        [$a, $b] = [$this->player(), $this->player()];
        $match = app(MatchService::class)->startFriend($a, $a->selectedDeck, $b, $b->selectedDeck, $this->acceptedInvitation($a, $b));

        return [$match->fresh(), $a, $b];
    }

    /** Amistad e invitación aceptada entre los dos: lo que `startFriend` exige (v0.3/05). */
    private function acceptedInvitation(User $from, User $to, bool $befriend = true): MatchInvitation
    {
        if ($befriend) {
            Friendship::create(['user_id' => $from->id, 'friend_id' => $to->id]);
            Friendship::create(['user_id' => $to->id, 'friend_id' => $from->id]);
        }
        $invitation = new MatchInvitation;
        $invitation->from_id = $from->id;
        $invitation->to_id = $to->id;
        $invitation->status = InvitationStatus::Accepted;
        $invitation->expires_at = now()->addMinutes(2);
        $invitation->save();

        return $invitation;
    }

    /** El jugador que tiene el turno y el que espera. */
    private function turnOrder(GameMatch $match, User $a, User $b): array
    {
        return $match->state['cur'] === 0 ? [$a, $b] : [$b, $a];
    }

    private function assertNoHiddenKeys(mixed $data): void
    {
        $json = json_encode($data);
        foreach (self::HIDDEN_KEYS as $key) {
            $this->assertStringNotContainsString("\"{$key}\":", $json, "Sale `{$key}`.");
        }
    }

    public function test_ca_p18_f02_a_c03_fuera_de_turno_409_sin_cambios(): void
    {
        [$match, $a, $b] = $this->friendMatch();
        [$active, $waiting] = $this->turnOrder($match, $a, $b);
        $before = $match->only(['seq', 'status']) + ['state' => $match->state, 'last_response' => $match->last_response];

        // Quien no tiene el turno, con el siguiente seq y con cualquier otro: 409 `not_your_turn` y nada cambia.
        foreach ([1, 2, 7] as $seq) {
            $this->act($waiting, $match, $seq, ['type' => 'endTurn'])
                ->assertStatus(409)
                ->assertJsonPath('error', 'not_your_turn');
        }
        $after = $match->fresh();
        $this->assertSame($before, $after->only(['seq', 'status']) + ['state' => $after->state, 'last_response' => $after->last_response]);

        // El de turno sí actúa; entonces el que esperaba tiene el turno y el anterior ya no.
        $this->act($active, $match, 1, ['type' => 'endTurn'])->assertOk()->assertJsonPath('seq', 1);
        $this->act($active, $match, 2, ['type' => 'endTurn'])->assertStatus(409)->assertJsonPath('error', 'not_your_turn');
        $this->assertSame(1, $match->fresh()->seq);
        $this->act($waiting, $match, 2, ['type' => 'endTurn'])->assertOk()->assertJsonPath('seq', 2);
    }

    public function test_ca_p18_f02_a_c03_el_rechazo_fuera_de_turno_es_del_motor_aunque_el_servidor_no_lo_vea(): void
    {
        // Segunda barrera (cli.js): con la respuesta guardada desfasada, Node sigue rechazando al canal sin turno.
        [$match, $a, $b] = $this->friendMatch();
        [, $waiting] = $this->turnOrder($match, $a, $b);
        $channel = $match->channelOf($waiting);

        $result = app(MatchEngine::class)->actAs($match->catalog_snapshot, $match->state, ['type' => 'endTurn'], $channel);

        $this->assertSame(['error' => 'not_your_turn'], $result);
    }

    public function test_adr_0008_un_tercero_recibe_404_en_la_partida_y_en_sus_acciones(): void
    {
        [$match] = $this->friendMatch();
        $outsider = $this->player();

        $this->act($outsider, $match, 1, ['type' => 'endTurn'])->assertNotFound();
        $this->actingAs($outsider)->get("/partidas/{$match->id}")->assertNotFound();
        $this->assertSame(0, $match->fresh()->seq);
    }

    public function test_ca_p18_f02_a_c01_cada_jugador_solo_ve_su_mano_y_lo_visible_de_la_mesa(): void
    {
        [$match, $a, $b] = $this->friendMatch();
        $state = $match->state;

        foreach ([[$a, 0], [$b, 1]] as [$user, $channel]) {
            $other = 1 - $channel;
            $props = null;
            $this->actingAs($user)->get("/partidas/{$match->id}")->assertOk()->assertInertia(function ($page) use (&$props) {
                $props = $page->toArray()['props'];
            });
            $view = $props['view'];

            $this->assertSame(
                array_column($state['channels'][$channel]['hand'], 'id'),
                array_column($view['channels'][$channel]['hand'], 'id'),
                'Cada jugador ve su propia mano.'
            );
            $this->assertArrayNotHasKey('hand', $view['channels'][$other], 'Nunca la mano del rival.');
            $this->assertSame(count($state['channels'][$other]['hand']), $view['channels'][$other]['handCount']);
            $this->assertSame(count($state['channels'][$other]['deck']), $view['channels'][$other]['deckCount']);
            $this->assertNoHiddenKeys($props);
            $json = json_encode($props);
            foreach ($state['channels'][$other]['hand'] as $card) {
                $this->assertStringNotContainsString("\"cid\":{$card['cid']},", $json);
            }
            foreach ($state['seed'] as $word) {
                $this->assertStringNotContainsString((string) $word, $json, 'Ni la semilla.');
            }
            // Los eventos del primer turno no dicen qué roba el rival.
            foreach ($props['events'] as $event) {
                if (in_array($event['type'], ['draw', 'burn'], true) && $event['channel'] === $other) {
                    $this->assertNull($event['card']);
                }
            }
        }
    }

    public function test_ca_p18_f02_a_c01_la_respuesta_de_una_accion_es_la_del_canal_de_quien_actua(): void
    {
        [$match, $a, $b] = $this->friendMatch();
        [$active, $waiting] = $this->turnOrder($match, $a, $b);
        $channel = $match->channelOf($active);
        $rivalHand = array_column($match->state['channels'][1 - $channel]['hand'], 'id');

        $response = $this->act($active, $match, 1, ['type' => 'endTurn'])->assertOk();

        $this->assertNoHiddenKeys($response->json());
        $this->assertArrayNotHasKey('rival', $response->json(), 'La vista del rival no viaja a quien actúa.');
        $this->assertArrayHasKey('hand', $response->json("view.channels.{$channel}"), 'Quien actúa ve su mano.');
        $this->assertArrayNotHasKey('hand', $response->json('view.channels.'.(1 - $channel)));
        $this->assertSame([], $response->json('legalActions'), 'Tras pasar turno, no le toca.');
        $this->assertSame([], $response->json('steps'), 'No hay IA: no hay pasos.');

        // El rival recibe lo suyo al volver a la página: su mano, no la de quien actuó, y sus acciones.
        $props = null;
        $this->actingAs($waiting)->get("/partidas/{$match->id}")->assertInertia(function ($page) use (&$props) {
            $props = $page->toArray()['props'];
        });
        $this->assertSame($rivalHand, array_slice(array_column($props['view']['channels'][1 - $channel]['hand'], 'id'), 0, count($rivalHand)), 'Su mano, más la carta que roba al empezar su turno.');
        $this->assertArrayNotHasKey('hand', $props['view']['channels'][$channel]);
        $this->assertContains(['type' => 'endTurn'], $props['legalActions']);
        $this->assertSame(1 - $channel, $props['view']['cur']);
    }

    public function test_ca_p18_f02_a_c03_la_ia_no_actua_en_partidas_con_dos_humanos(): void
    {
        [$match, $a, $b] = $this->friendMatch();
        [$active, $waiting] = $this->turnOrder($match, $a, $b);

        $response = $this->act($active, $match, 1, ['type' => 'endTurn'])->assertOk();
        $this->act($waiting, $match, 2, ['type' => 'endTurn'])->assertOk();

        $state = $match->fresh()->state;
        $this->assertSame([false, false], array_column($state['channels'], 'ai'));
        $this->assertSame([], $response->json('steps'));
        $this->assertSame(2, $match->fresh()->seq, 'Cada acción avanza una sola vez: nadie juega por el rival.');
        $this->assertSame($match->state['cur'], $state['cur'], 'Dos pasos de turno devuelven el turno al primero.');
    }

    public function test_adr_0008_el_fin_de_una_partida_entre_amigos_no_da_monedas_ni_experiencia_y_cada_uno_ve_su_resultado(): void
    {
        [$match, $a, $b] = $this->friendMatch();
        [$active, $waiting] = $this->turnOrder($match, $a, $b);
        $channel = $match->channelOf($active);
        $coins = [$a->fresh()->coins ?? null, $b->fresh()->coins ?? null];
        $xp = [$a->fresh()->xp, $b->fresh()->xp];

        // El que tiene el turno remata a los viewers del rival con un creador listo.
        $state = $match->state;
        $state['nextUid'] = 1000;
        $state['channels'][$channel]['board'] = [$this->unit(901, 'streamer', 5, 5)];
        $state['channels'][1 - $channel]['board'] = [];
        $state['channels'][1 - $channel]['viewers'] = 3;
        $match->state = $state;
        $view = app(MatchEngine::class)->view($match->catalog_snapshot, $state, $channel);
        $match->last_response = ['seq' => 0, 'actor' => 0, 'channels' => [
            $channel => ['seq' => 0, 'events' => [], 'view' => $view['view'], 'legalActions' => $view['legalActions'], 'over' => null],
            1 - $channel => ['seq' => 0, 'events' => [], 'view' => app(MatchEngine::class)->view($match->catalog_snapshot, $state, 1 - $channel)['view'], 'legalActions' => [], 'over' => null],
        ]];
        $match->save();

        $response = $this->act($active, $match, 1, ['type' => 'attack', 'attacker' => 901, 'target' => 'face'])->assertOk();

        $fresh = $match->fresh();
        $this->assertSame(MatchStatus::Finished, $fresh->status);
        $this->assertSame($channel === 0 ? 'win' : 'lose', $fresh->result, 'El resultado guardado es el del canal 0.');
        $this->assertSame('win', $response->json('over'));
        $this->assertSame('lose', $fresh->last_response['channels'][1 - $channel]['over'], 'El rival ve su derrota.');
        $this->assertArrayNotHasKey('reward', $response->json());
        $this->assertArrayNotHasKey('xp', $response->json());
        $this->assertSame($xp, [$a->fresh()->xp, $b->fresh()->xp]);
        $this->assertSame($coins, [$a->fresh()->coins ?? null, $b->fresh()->coins ?? null]);
        $this->assertSame(0, GameMatch::valid()->count(), 'No cuenta para el récord ni los logros.');

        $this->actingAs($waiting)->get("/partidas/{$match->id}")->assertOk()->assertInertia(fn ($page) => $page->where('view.over', 'lose'));
    }

    public function test_ca_p18_f02_a_c03_si_la_respuesta_guardada_esta_desfasada_el_rechazo_del_motor_es_409_no_422(): void
    {
        [$match, $a, $b] = $this->friendMatch();
        [, $waiting] = $this->turnOrder($match, $a, $b);
        $channel = $match->channelOf($waiting);
        $last = $match->last_response;
        $last['channels'][$channel]['view']['cur'] = $channel; // el servidor cree que le toca, el estado dice que no
        $last['channels'][$channel]['legalActions'] = [['type' => 'endTurn']];
        $match->last_response = $last;
        $match->save();
        $stateBefore = $match->fresh()->state;

        $this->act($waiting, $match, 1, ['type' => 'endTurn'])->assertStatus(409)->assertJsonPath('error', 'not_your_turn');

        $this->assertSame($stateBefore, $match->fresh()->state);
        $this->assertSame(0, $match->fresh()->seq);
    }

    public function test_ca_p18_f02_a_c03_el_reintento_del_ultimo_seq_solo_lo_contesta_quien_actuo(): void
    {
        [$match, $a, $b] = $this->friendMatch();
        [$active, $waiting] = $this->turnOrder($match, $a, $b);
        $first = $this->act($active, $match, 1, ['type' => 'endTurn'])->assertOk()->json();

        $this->act($active, $match, 1, ['type' => 'endTurn'])->assertOk()->assertExactJson($first); // su reintento: la misma respuesta
        // El otro, que ya tiene el turno, envía el mismo seq: no es su reintento y no recibe la respuesta del que actuó.
        $other = $this->act($waiting, $match, 1, ['type' => 'endTurn'])->assertStatus(409);
        $this->assertNotSame($first, $other->json());
        $this->assertArrayHasKey('hand', $other->json('view.channels.'.$match->channelOf($waiting)));
        $this->assertSame(1, $match->fresh()->seq);
    }

    public function test_adr_0008_una_partida_entre_amigos_necesita_dos_jugadores_distintos_con_su_mazo(): void
    {
        [$a, $b, $c] = [$this->player(), $this->player(), $this->player()];
        $service = app(MatchService::class);
        $invitation = $this->acceptedInvitation($a, $b);
        $pending = $this->acceptedInvitation($a, $c, befriend: false);
        $pending->forceFill(['status' => InvitationStatus::Pending]);
        $stranger = new MatchInvitation;
        $stranger->forceFill(['from_id' => $b->id, 'to_id' => $c->id, 'status' => InvitationStatus::Accepted]);

        foreach ([
            fn () => $service->startFriend($a, $a->selectedDeck, $a, $a->selectedDeck, $invitation),
            fn () => $service->startFriend($a, $b->selectedDeck, $b, $b->selectedDeck, $invitation),
            fn () => $service->startFriend($a, $a->selectedDeck, $b, $a->selectedDeck, $invitation),
            // Invitación sin aceptar, de otros jugadores o sin amistad (GAP-043)
            fn () => $service->startFriend($a, $a->selectedDeck, $c, $c->selectedDeck, $pending),
            fn () => $service->startFriend($a, $a->selectedDeck, $b, $b->selectedDeck, $stranger),
            fn () => $service->startFriend($a, $a->selectedDeck, $c, $c->selectedDeck, $this->acceptedInvitation($a, $c, befriend: false)),
        ] as $start) {
            try {
                $start();
                $this->fail('Debía rechazar la partida.');
            } catch (InvalidArgumentException) {
                // esperado
            }
        }
        $this->assertSame(0, GameMatch::count());
    }

    public function test_adr_0008_si_el_motor_no_devuelve_lo_del_rival_falla_como_motor_no_disponible(): void
    {
        $script = tempnam(sys_get_temp_dir(), 'engine').'.js';
        file_put_contents($script, 'process.stdout.write(JSON.stringify({state: {}, events: [], view: {}, legalActions: [], over: null}));');
        config(['stramers.engine.script' => $script]);

        try {
            $this->expectException(MatchEngineFailed::class);
            app(MatchEngine::class)->createFriend([], [[], []], str_repeat('a', 32));
        } finally {
            unlink($script);
        }
    }
}
