<?php

namespace Tests\Feature\Match;

use App\Enums\MatchStatus;
use App\Events\MatchAdvanced;
use App\Jobs\TurnTimeout;
use App\Services\MatchEngine;
use App\Services\TurnTimeouts;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Queue;
use Tests\Feature\Match\Concerns\BuildsTurnTimeouts;
use Tests\TestCase;

/**
 * Tiempo de turno (v0.3/08, CAP18-F02-AC04 y AC05, OT-010, GAP-053): hora simulada con Carbon y Node real. La cola y el
 * programador reales quedan pendientes de integración: aquí el trabajo y la barrida se invocan a mano.
 */
class TurnTimeoutTest extends TestCase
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

    public function test_ca_p18_f02_a_c04_turno_agotado_pasa_solo(): void
    {
        Event::fake([MatchAdvanced::class]);
        [$match, $active, $waiting] = $this->friendMatch();
        $this->assertSame('2026-12-01 12:01:15', $match->turn_ends_at->toDateTimeString());
        $first = $match->state['cur'];

        $this->expire($match);

        $fresh = $match->fresh();
        $this->assertSame(1, $fresh->seq);
        $this->assertSame(1 - $first, $fresh->state['cur']);
        $this->assertSame($match->state['turn'] + 1, $fresh->state['turn']);
        $this->assertSame('2026-12-01 12:02:32', $fresh->turn_ends_at->toDateTimeString()); // 75 s desde que empieza el turno nuevo
        $this->assertSame(1, $fresh->{"timeouts_{$first}"});
        $this->assertSame(MatchStatus::Started, $fresh->status);
        // El rival (que ahora tiene el turno) recibe su vista y quien se agotó también la suya, cada uno por su canal.
        Event::assertDispatchedTimes(MatchAdvanced::class, 2);
        Event::assertDispatched(MatchAdvanced::class, fn ($e) => $e->toId === $waiting->id && $e->seq === 1
            && $e->broadcastWith()['steps'][0]['view']['cur'] === $fresh->channelOf($waiting) && $e->broadcastWith()['turnEndsIn'] === 75000);
        Event::assertDispatched(MatchAdvanced::class, fn ($e) => $e->toId === $active->id && $e->seq === 1);
    }

    public function test_ca_p18_f02_a_c04_turno_agotado_pasa_solo_y_no_si_el_seq_cambio(): void
    {
        [$match, $active, $waiting] = $this->friendMatch();
        $turn = $match->state['turn'];
        $this->act($active, $match, 1, ['type' => 'endTurn'])->assertOk(); // el turno ya cambió antes del plazo
        $this->act($waiting, $match, 2, ['type' => 'endTurn'])->assertOk();

        // El trabajo del turno viejo no pasa el turno de otro, aunque su plazo y el actual hayan vencido.
        Carbon::setTestNow($match->fresh()->turn_ends_at->copy()->addSeconds(100));
        $this->expire($match, $turn, false);
        $this->assertSame(2, $match->fresh()->seq);

        $this->expire($match, $turn + 2, false); // el del turno actual sí
        $this->assertSame(3, $match->fresh()->seq);
    }

    public function test_ca_p18_f02_a_c04_accion_tras_el_plazo_se_rechaza_y_el_turno_pasa(): void
    {
        // Con el plazo vencido y el trabajo sin ejecutar (cola caída), actuar no esquiva el contador de turnos agotados.
        [$match, $active] = $this->friendMatch();
        $first = $match->channelOf($active);
        Carbon::setTestNow($match->turn_ends_at->copy()->addSeconds(30));

        $response = $this->act($active, $match, 1, ['type' => 'endTurn'])->assertStatus(409)->assertJsonPath('error', 'turn_expired');

        $fresh = $match->fresh();
        $this->assertSame(1, $fresh->seq); // el `seq` 1 es el del vencimiento, no el de la acción
        $this->assertSame(1, $fresh->{"timeouts_{$first}"}); // no se reinicia
        $this->assertSame(1 - $first, $fresh->state['cur']);
        $response->assertJsonPath('seq', 1)->assertJsonPath('view.cur', 1 - $first);
        $this->assertSame(75000, $response->json('turnEndsIn'));
    }

    public function test_ca_p18_f02_a_c04_si_el_motor_rechaza_pasar_el_turno_se_informa_y_se_quita_el_plazo(): void
    {
        Exceptions::fake();
        [$match] = $this->friendMatch();
        $calls = 0;
        $this->app->instance(MatchEngine::class, new class($calls) extends MatchEngine
        {
            public function __construct(private int &$calls) {}

            public function actAs(array $snapshot, array $state, array $action, int $channel): array
            {
                $this->calls++;

                return ['error' => 'illegal_action'];
            }
        });

        $this->expire($match);
        $this->assertNull($match->fresh()->turn_ends_at);
        $this->assertSame(0, $match->fresh()->seq);
        Exceptions::assertReported(fn (\RuntimeException $e) => str_contains($e->getMessage(), 'rechaza pasar el turno'));

        Carbon::setTestNow('2026-12-02 00:00:00');
        Artisan::call('matches:expire-turns'); // la barrida ya no la recoge: Node no se llama cada minuto
        $this->assertSame(1, $calls);
    }

    public function test_ca_p18_f02_a_c04_antes_del_plazo_no_pasa(): void
    {
        [$match] = $this->friendMatch();
        Carbon::setTestNow('2026-12-01 12:01:14');

        $this->expire($match, null, false);

        $this->assertSame(0, $match->fresh()->seq);
    }

    public function test_ca_p18_f02_a_c04_el_job_y_la_barrida_son_idempotentes(): void
    {
        [$match] = $this->friendMatch();
        $turn = $match->state['turn'];
        Carbon::setTestNow('2026-12-01 12:01:16');

        (new TurnTimeout($match->id, $turn))->handle(app(TurnTimeouts::class));
        (new TurnTimeout($match->id, $turn))->handle(app(TurnTimeouts::class)); // el mismo trabajo otra vez (reintento o duplicado)
        Artisan::call('matches:expire-turns'); // la barrida llega después: el turno ya cambió y su plazo nuevo no ha vencido
        $this->assertSame(1, $match->fresh()->seq);

        Carbon::setTestNow('2026-12-01 12:02:40'); // sin trabajo (se perdió): la barrida sola pasa el turno, una vez
        Artisan::call('matches:expire-turns');
        Artisan::call('matches:expire-turns');
        $this->assertSame(2, $match->fresh()->seq);
    }

    public function test_ca_p18_f02_a_c04_carrera_accion_y_vencimiento_gana_una_sola(): void
    {
        // La acción justo en el plazo gana y el vencimiento (turno viejo) no pasa un segundo turno.
        [$match, $active] = $this->friendMatch();
        $turn = $match->state['turn'];
        Carbon::setTestNow($match->turn_ends_at->copy()->subSecond());
        $this->act($active, $match, 1, ['type' => 'endTurn'])->assertOk();
        $this->expire($match, $turn, false);
        $this->assertSame(1, $match->fresh()->seq);
        $this->assertSame(0, $match->fresh()->timeouts_0 + $match->fresh()->timeouts_1);
        $this->setUpTurnTime();

        // Y al revés: vence primero y la acción tardía recibe 409 sin cambiar nada (ni se confunde con un reintento).
        [$match2, $active2] = $this->friendMatch();
        $this->expire($match2);
        $this->act($active2, $match2, 1, ['type' => 'endTurn'])->assertStatus(409)->assertJsonPath('error', 'not_your_turn');
        $this->assertSame(1, $match2->fresh()->seq);
    }

    public function test_ca_p18_f02_a_c04_una_jugada_dentro_del_turno_no_cambia_el_plazo_y_el_vencimiento_sigue_valiendo(): void
    {
        [$match, $active] = $this->friendMatch();
        $channel = $match->channelOf($active);
        $match = $this->tableFor($match, $channel, ['streamer']);
        $deadline = $match->turn_ends_at;
        Carbon::setTestNow($deadline->copy()->subSeconds(30));
        $this->act($active, $match, 1, ['type' => 'play', 'handIndex' => 0, 'targets' => []])->assertOk();
        $this->assertSame($deadline->toDateTimeString(), $match->fresh()->turn_ends_at->toDateTimeString());

        $this->expire($match); // el seq es 1 pero el turno es el mismo: sigue vigente

        $this->assertSame(2, $match->fresh()->seq);
        $this->assertNotSame($channel, $match->fresh()->state['cur']);
    }

    public function test_ca_p18_f02_a_c04_cada_turno_programa_su_trabajo_con_retraso(): void
    {
        Queue::fake();
        [$match, $active] = $this->friendMatch();
        $turn = $match->state['turn'];
        Queue::assertPushed(TurnTimeout::class, fn ($job) => $job->matchId === $match->id && $job->turn === $turn && Carbon::parse('2026-12-01 12:01:15')->equalTo($job->delay));

        $this->act($active, $match, 1, ['type' => 'endTurn'])->assertOk();

        Queue::assertPushed(TurnTimeout::class, fn ($job) => $job->turn === $turn + 1);
        Queue::assertPushed(TurnTimeout::class, 2);
    }

    public function test_ca_p18_f02_a_c04_el_cliente_recibe_los_ms_restantes_de_la_hora_del_servidor(): void
    {
        [$match, $active, $waiting] = $this->friendMatch();
        Carbon::setTestNow('2026-12-01 12:01:00');

        $this->actingAs($waiting)->get("/partidas/{$match->id}")->assertInertia(fn ($page) => $page->where('turnEndsIn', 15000)->where('countdownSeconds', 15));
        $this->act($active, $match, 1, ['type' => 'endTurn'])->assertOk()->assertJsonPath('turnEndsIn', 75000);
    }

    public function test_ca_p18_f02_a_c04_la_partida_contra_la_ia_no_tiene_tiempo_de_turno(): void
    {
        Queue::fake();
        Event::fake([MatchAdvanced::class]);
        $solo = $this->player();
        $match = $this->start($solo);
        $this->assertNull($match->turn_ends_at);

        Carbon::setTestNow('2026-12-01 20:00:00'); // horas después: una de amigos ya habría vencido muchos turnos
        app(TurnTimeouts::class)->expire($match->id);
        Artisan::call('matches:expire-turns');

        $this->assertSame(0, $match->fresh()->seq);
        Queue::assertNotPushed(TurnTimeout::class);
        $this->actingAs($solo)->get("/partidas/{$match->id}")->assertInertia(fn ($page) => $page->where('turnEndsIn', null));
    }

    public function test_ca_p18_f02_a_c04_el_vencimiento_se_difunde_despues_del_commit(): void
    {
        $levels = [];
        Event::listen(MatchAdvanced::class, function () use (&$levels) {
            $levels[] = DB::transactionLevel();
        });
        [$match] = $this->friendMatch();
        Carbon::setTestNow($match->turn_ends_at->copy()->addSecond());

        DB::transaction(function () use ($match, &$levels) {
            app(TurnTimeouts::class)->expire($match->id);
            $this->assertSame([], $levels, 'Dentro de la transacción todavía no se ha difundido nada.');
        });

        $this->assertSame([1, 1], $levels); // uno por jugador, ya fuera de la transacción (nivel de la prueba)
    }

    public function test_ca_p18_f02_a_c04_el_vencimiento_no_filtra_informacion_oculta(): void
    {
        Event::fake([MatchAdvanced::class]);
        [$match, $active, $waiting] = $this->friendMatch();
        $channel = $match->channelOf($active);
        $this->expire($match);

        Event::assertDispatched(MatchAdvanced::class, function (MatchAdvanced $event) use ($match, $channel) {
            $mine = $event->toId === $match->opponent_id ? 1 : 0; // el canal de quien recibe
            $payload = $event->broadcastWith();
            $this->assertSame(['matchId', 'seq', 'steps', 'legalActions', 'turnEndsIn'], array_keys($payload));
            $view = $payload['steps'][0]['view'];
            $this->assertArrayHasKey('hand', $view['channels'][$mine]);
            $this->assertArrayNotHasKey('hand', $view['channels'][1 - $mine]);
            $json = json_encode($payload);
            foreach ($match->state['channels'][1 - $mine]['hand'] as $card) {
                $this->assertStringNotContainsString("\"cid\":{$card['cid']},", $json, 'Nunca la mano del otro.');
            }
            foreach ($match->state['seed'] as $word) {
                $this->assertStringNotContainsString((string) $word, $json);
            }
            foreach (['seed', 'rng', 'deck', 'catalog_snapshot', 'state', 'timeouts'] as $key) {
                $this->assertStringNotContainsString("\"{$key}\":", $json);
            }
            $this->assertNotNull($channel);

            return true;
        });
    }
}
