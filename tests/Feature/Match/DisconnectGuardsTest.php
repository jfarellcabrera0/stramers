<?php

namespace Tests\Feature\Match;

use App\Enums\MatchStatus;
use App\Events\MatchAdvanced;
use App\Events\RivalPresenceChanged;
use App\Models\GameMatch;
use App\Services\MatchEngine;
use App\Services\MatchForfeit;
use Database\Seeders\CardSeeder;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\RateLimiter;
use Tests\Feature\Friends\Concerns\BuildsInvitations;
use Tests\Feature\Match\Concerns\BuildsMatchTables;
use Tests\Feature\Match\Concerns\BuildsPresence;
use Tests\TestCase;

/**
 * Cierre por abandono, concurrencia y seguridad del latido (v0.3/09, CAP18-F02-AC06, GAP-056, GAP-057). Mismos dobles que
 * `DisconnectTest`: Reverb (`Event::fake`), cola y programador simulados; Node real.
 */
class DisconnectGuardsTest extends TestCase
{
    use BuildsInvitations;
    use BuildsMatchTables;
    use BuildsPresence;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CardSeeder::class);
        RateLimiter::clear('match-heartbeat');
    }

    protected function tearDown(): void
    {
        $this->travelBack();
        parent::tearDown();
    }

    public function test_ca_p18_f02_a_c06_el_abandono_es_idempotente_y_cede_ante_otro_cierre_de_la_partida(): void
    {
        Event::fake([MatchAdvanced::class]);
        [$match] = $this->friendMatch();
        $forfeit = app(MatchForfeit::class);

        $this->assertTrue($forfeit->forfeit($match, 1));
        $this->assertFalse($forfeit->forfeit($match, 1)); // la segunda vez no cierra otra vez
        $this->assertFalse($forfeit->forfeit($match, 0));
        $this->assertSame(1, $match->fresh()->seq);
        $this->assertSame('win', $match->fresh()->result);
        Event::assertDispatchedTimes(MatchAdvanced::class, 1);
    }

    public function test_ca_p18_f02_a_c06_si_otra_peticion_cambia_la_partida_a_mitad_el_abandono_no_se_guarda(): void
    {
        Event::fake([MatchAdvanced::class]);
        [$match] = $this->friendMatch();
        $real = app(MatchEngine::class);
        // La acción del jugador (o el tiempo de turno de v0.3/08) se adelanta entre la lectura y el guardado.
        $this->app->instance(MatchEngine::class, \Mockery::mock($real)->makePartial()
            ->shouldReceive('forfeit')->once()->andReturnUsing(function (...$args) use ($match, $real) {
                GameMatch::whereKey($match->id)->update(['seq' => $match->seq + 1]);

                return $real->forfeit(...$args);
            })->getMock());

        $this->assertFalse(app(MatchForfeit::class)->forfeit($match, 0));
        $this->assertSame(MatchStatus::Started, $match->fresh()->status);
        $this->assertSame(1, $match->fresh()->seq);
        Event::assertNotDispatched(MatchAdvanced::class);
    }

    public function test_ca_p18_f02_a_c06_volver_justo_antes_del_cierre_impide_la_derrota(): void
    {
        Event::fake([MatchAdvanced::class, RivalPresenceChanged::class]);
        Queue::fake();
        [$match, $a, $b] = $this->friendMatch();
        $start = now()->startOfSecond();
        $this->travelTo($start->copy()->addSeconds(60));
        $this->sweep();
        $since = $match->fresh()->away_since->getTimestamp();
        $away = $match->fresh()->away_channel;
        $this->travelTo($start->copy()->addSeconds(60 + 125));

        // El jugador vuelve en la ventana entre la comprobación del trabajo y el UPDATE: la condición de ausencia ya no se cumple.
        GameMatch::whereKey($match->id)->update(['away_channel' => null, 'away_since' => null]);
        $this->assertFalse(app(MatchForfeit::class)->forfeitIfDue($match, $away, $since));
        $this->assertSame(MatchStatus::Started, $match->fresh()->status);
    }

    public function test_ca_p18_f02_a_c06_el_latido_solo_lo_envia_un_jugador_de_la_partida(): void
    {
        [$match, $a, $b] = $this->friendMatch();
        $outsider = $this->player();

        $this->postJson("/partidas/{$match->id}/latido")->assertUnauthorized();
        $this->beat($outsider, $match)->assertNotFound();
        $this->assertNull($match->fresh()->seen_at_0);
        $lonely = $this->player();
        $solo = $this->start($lonely);
        $this->beat($lonely, $solo)->assertNotFound(); // contra la IA no hay presencia
        // El canal sale del servidor: un canal en la petición se ignora y la respuesta no lleva nada de la partida.
        $response = $this->actingAs($b)->postJson("/partidas/{$match->id}/latido", ['channel' => 0])->assertOk();
        $response->assertExactJson(['active' => true, 'returned' => false]);
        $this->assertNull($match->fresh()->seen_at_0);
        $this->assertNotNull($match->fresh()->seen_at_1);
    }

    public function test_ca_p18_f02_a_c06_el_latido_tiene_limite_de_frecuencia(): void
    {
        [$match, $a] = $this->friendMatch();

        for ($i = 0; $i < 20; $i++) {
            $this->beat($a, $match)->assertOk();
        }
        $this->beat($a, $match)->assertStatus(429);
    }

    public function test_ca_p18_f02_a_c06_el_aviso_de_presencia_va_al_canal_privado_del_rival_con_carga_minima(): void
    {
        [$match, $a, $b] = $this->friendMatch();
        $event = new RivalPresenceChanged($b->id, $match->id, true, 120);

        $this->assertInstanceOf(ShouldBroadcast::class, $event);
        $this->assertInstanceOf(ShouldDispatchAfterCommit::class, $event);
        $this->assertSame('private-player.'.$b->id, $event->broadcastOn()->name);
        $this->assertSame(['matchId' => $match->id, 'away' => true, 'secondsLeft' => 120], $event->broadcastWith());
    }

    public function test_ca_p18_f02_a_c06_un_latido_tras_el_cierre_dice_que_la_partida_ya_no_esta_en_curso(): void
    {
        Event::fake([MatchAdvanced::class]);
        [$match, $a, $b] = $this->friendMatch();
        app(MatchForfeit::class)->forfeit($match, 0);

        $this->beat($a, $match)->assertOk()->assertExactJson(['active' => false, 'returned' => false]);
    }
}
