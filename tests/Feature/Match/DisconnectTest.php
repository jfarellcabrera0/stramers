<?php

namespace Tests\Feature\Match;

use App\Enums\MatchStatus;
use App\Events\MatchAdvanced;
use App\Events\RivalPresenceChanged;
use App\Jobs\ForfeitIfAway;
use App\Models\CoinTransaction;
use App\Models\GameMatch;
use App\Services\MatchForfeit;
use Database\Seeders\CardSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Tests\Feature\Friends\Concerns\BuildsInvitations;
use Tests\Feature\Match\Concerns\BuildsMatchTables;
use Tests\Feature\Match\Concerns\BuildsPresence;
use Tests\TestCase;

/**
 * Desconexión y vuelta en una partida entre amigos (v0.3/09, CAP18-F02-AC06, GAP-056). Corre con el Node real y tiempo simulado
 * (`travelTo`). Quedan simulados Reverb (`Event::fake`), la cola (`Queue::fake`) y el programador (se invoca el comando): sin dos
 * navegadores, sin Reverb ni `schedule:work` reales.
 */
class DisconnectTest extends TestCase
{
    use BuildsInvitations;
    use BuildsMatchTables;
    use BuildsPresence;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CardSeeder::class);
    }

    protected function tearDown(): void
    {
        $this->travelBack();
        parent::tearDown();
    }

    public function test_ca_p18_f02_a_c06_sin_volver_en_2_minutos_pierde(): void
    {
        Event::fake([MatchAdvanced::class, RivalPresenceChanged::class]);
        Queue::fake();
        [$match, $a, $b] = $this->friendMatch();
        $coins = CoinTransaction::count();
        $start = now()->startOfSecond();

        $this->beat($a, $match)->assertOk();
        $this->beat($b, $match)->assertOk();
        // 100 s después solo late el invitado (b): a lleva más de 90 s sin latido y se le marca desconectado.
        $this->travelTo($start->copy()->addSeconds(100));
        $this->beat($b, $match)->assertOk();
        $this->sweep();

        $match->refresh();
        $this->assertSame(0, $match->away_channel);
        Event::assertDispatched(RivalPresenceChanged::class, fn ($e) => $e->toId === $b->id && $e->away && $e->secondsLeft === 120 && $e->matchId === $match->id);
        // El trabajo se retrasa exactamente la gracia configurada, contada desde la marca.
        Queue::assertPushed(ForfeitIfAway::class, fn ($job) => $job->channel === 0 && $job->delay->getTimestamp() === now()->getTimestamp() + config('stramers.disconnect_grace_seconds'));
        $this->assertSame(MatchStatus::Started, $match->status);

        // El guard de tiempo: el trabajo ejecutado antes de vencer la gracia (60 s después de la marca) no cierra nada.
        $this->travelTo($start->copy()->addSeconds(100 + 60));
        (new ForfeitIfAway($match->id, 0, $match->away_since->getTimestamp()))->handle(app(MatchForfeit::class));
        $this->assertSame(MatchStatus::Started, $match->fresh()->status);
        $this->assertSame(0, $match->fresh()->seq);

        // Pasan 2 minutos sin que vuelva: el trabajo retrasado cierra la partida por abandono.
        $this->travelTo($start->copy()->addSeconds(100 + 121));
        $this->beat($b, $match)->assertOk();
        (new ForfeitIfAway($match->id, 0, $match->away_since->getTimestamp()))->handle(app(MatchForfeit::class));

        $match->refresh();
        $this->assertSame(MatchStatus::Finished, $match->status);
        $this->assertSame('lose', $match->result); // el resultado guardado es el del canal 0
        $this->assertSame(1, $match->seq);
        $this->assertNotNull($match->finished_at);
        $this->assertSame('lose', $match->last_response['channels'][0]['view']['over']);
        $this->assertSame('win', $match->last_response['channels'][1]['view']['over']);
        $this->assertSame('forfeit', $match->last_response['channels'][1]['view']['overReason']);
        // Sin monedas, XP ni logros (ADR-0008).
        $this->assertSame($coins, CoinTransaction::count());
        $this->assertArrayNotHasKey('reward', $match->last_response['channels'][1]);
        $this->assertArrayNotHasKey('xp', $match->last_response['channels'][1]);
        // El que se queda recibe el cierre por su canal; el que abandona lo ve al volver.
        Event::assertDispatched(MatchAdvanced::class, fn ($e) => $e->toId === $b->id && $e->seq === 1 && $e->steps[0]['view']['over'] === 'win');
        $this->assertSame('lose', $this->actingAs($a)->get("/partidas/{$match->id}")->assertOk()->viewData('page')['props']['view']['over']);
    }

    public function test_ca_p18_f02_a_c06_el_barrido_cierra_el_abandono_aunque_se_pierda_el_trabajo(): void
    {
        Event::fake([MatchAdvanced::class, RivalPresenceChanged::class]);
        Queue::fake();
        [$match, $a, $b] = $this->friendMatch();
        $start = now()->startOfSecond();
        $this->beat($a, $match);

        $this->travelTo($start->copy()->addSeconds(100));
        $this->beat($a, $match);
        $this->sweep(); // b nunca latió: cuenta desde que se creó la partida
        $this->assertSame(1, $match->fresh()->away_channel);

        $this->travelTo($start->copy()->addSeconds(100 + 119));
        $this->beat($a, $match);
        $this->sweep();
        $this->assertSame(MatchStatus::Started, $match->fresh()->status);

        $this->travelTo($start->copy()->addSeconds(100 + 121));
        $this->beat($a, $match);
        $this->sweep();
        $match->refresh();
        $this->assertSame(MatchStatus::Finished, $match->status);
        $this->assertSame('win', $match->result);
        $this->sweep(); // idempotente
        $this->assertSame(1, $match->fresh()->seq);
        Event::assertDispatchedTimes(MatchAdvanced::class, 1);
    }

    public function test_ca_p18_f02_a_c06_vuelve_a_tiempo_y_retoma(): void
    {
        Event::fake([MatchAdvanced::class, RivalPresenceChanged::class]);
        Queue::fake();
        [$match, $a, $b] = $this->friendMatch();
        $start = now()->startOfSecond();
        $this->beat($a, $match);
        $this->beat($b, $match);
        $viewBefore = $match->last_response['channels'][0]['view'];

        $this->travelTo($start->copy()->addSeconds(100));
        $this->beat($b, $match);
        $this->sweep();
        $this->assertSame(0, $match->fresh()->away_channel);

        // Vuelve a los 60 s: el latido lo limpia y el rival recibe «ha vuelto».
        $this->travelTo($start->copy()->addSeconds(160));
        $this->beat($a, $match)->assertOk()->assertExactJson(['active' => true, 'returned' => true]);
        $match->refresh();
        $this->assertNull($match->away_channel);
        $this->assertNull($match->away_since);
        Event::assertDispatched(RivalPresenceChanged::class, fn ($e) => $e->toId === $b->id && ! $e->away && $e->secondsLeft === 0);

        // El trabajo de la ausencia anterior ya no hace nada, ni a los 2 minutos ni con un barrido.
        $this->travelTo($start->copy()->addSeconds(300));
        $this->beat($a, $match);
        $this->beat($b, $match);
        (new ForfeitIfAway($match->id, 0, $start->copy()->addSeconds(100)->getTimestamp()))->handle(app(MatchForfeit::class));
        $this->sweep();
        $this->assertSame(MatchStatus::Started, $match->fresh()->status);
        $this->assertSame(0, $match->fresh()->seq);
        // Retoma en el mismo punto: GET devuelve SU estado visible, sin la mano del rival.
        $props = $this->actingAs($a)->get("/partidas/{$match->id}")->assertOk()->viewData('page')['props'];
        $this->assertEquals($viewBefore, $props['view']);
        $this->assertArrayNotHasKey('hand', $props['view']['channels'][1]);
        $this->assertNull($props['rivalAway']);
        Event::assertNotDispatched(MatchAdvanced::class);
    }

    public function test_ca_p18_f02_a_c06_actuar_o_abrir_la_pantalla_cuentan_como_volver(): void
    {
        Event::fake([MatchAdvanced::class, RivalPresenceChanged::class]);
        Queue::fake();
        [$match, $a, $b] = $this->friendMatch();
        $this->travelTo(now()->addSeconds(100));
        $this->sweep();
        $this->assertNotNull($match->fresh()->away_channel);
        $away = $match->fresh()->away_channel;
        [$gone, $rival] = $away === 0 ? [$a, $b] : [$b, $a];

        $props = $this->actingAs($rival)->get("/partidas/{$match->id}")->viewData('page')['props'];
        $this->assertSame(['secondsLeft' => 120], $props['rivalAway']);
        $this->assertNull($this->actingAs($gone)->get("/partidas/{$match->id}")->assertOk()->viewData('page')['props']['rivalAway']);
        $this->assertNull($match->fresh()->away_channel);
        Event::assertDispatched(RivalPresenceChanged::class, fn ($e) => ! $e->away && $e->toId === $rival->id);
    }

    public function test_ca_p18_f02_a_c06_quien_late_a_tiempo_o_en_segundo_plano_no_se_marca(): void
    {
        Event::fake([RivalPresenceChanged::class]);
        Queue::fake();
        [$match, $a, $b] = $this->friendMatch();
        $start = now()->startOfSecond();
        $this->beat($a, $match);
        $this->beat($b, $match);

        // Una pestaña oculta con los temporizadores limitados (un latido cada 60 s, como Chrome tras 5 min) no se marca nunca.
        foreach ([60, 120, 180, 240, 300, 360] as $s) {
            $this->travelTo($start->copy()->addSeconds($s));
            $this->beat($a, $match);
            $this->beat($b, $match);
            $this->sweep();
        }
        $this->assertNull($match->fresh()->away_channel);
        Event::assertNotDispatched(RivalPresenceChanged::class);
        Queue::assertNotPushed(ForfeitIfAway::class);
    }

    public function test_ca_p18_f02_a_c06_el_turno_sigue_corriendo_con_el_rival_desconectado(): void
    {
        Event::fake([RivalPresenceChanged::class, MatchAdvanced::class]);
        Queue::fake();
        [$match, $a, $b] = $this->friendMatch();
        [$active, $waiting] = $match->state['cur'] === 0 ? [$a, $b] : [$b, $a];
        $this->travelTo(now()->addSeconds(100));
        $this->beat($active, $match);
        $this->sweep(); // el que espera lleva demasiado sin latido
        $this->assertSame($match->channelOf($waiting), $match->fresh()->away_channel);

        // Quien tiene el turno sigue jugando (su plazo de turno sigue vigente): la acción se aplica y la ausencia del otro no se toca.
        $match->forceFill(['turn_ends_at' => now()->addSeconds(60)])->save();
        $this->act($active, $match, 1, ['type' => 'endTurn'])->assertOk();
        $this->assertSame(1, $match->fresh()->seq);
        $this->assertSame($match->channelOf($waiting), $match->fresh()->away_channel);
        $this->assertSame(MatchStatus::Started, $match->fresh()->status);
    }

    public function test_ca_p18_f02_a_c06_actuar_cuenta_como_volver(): void
    {
        Event::fake([RivalPresenceChanged::class, MatchAdvanced::class]);
        Queue::fake();
        [$match, $a, $b] = $this->friendMatch();
        [$active, $waiting] = $match->state['cur'] === 0 ? [$a, $b] : [$b, $a];
        $this->travelTo(now()->addSeconds(100));
        $this->beat($waiting, $match);
        $this->sweep(); // el que tiene el turno es el ausente
        $this->assertSame($match->channelOf($active), $match->fresh()->away_channel);

        // Su acción por POST (sin latido ni recarga) lo da por vuelto y avisa al rival.
        $match->forceFill(['turn_ends_at' => now()->addSeconds(60)])->save();
        $this->act($active, $match, 1, ['type' => 'endTurn'])->assertOk();
        $this->assertNull($match->fresh()->away_channel);
        Event::assertDispatched(RivalPresenceChanged::class, fn ($e) => ! $e->away && $e->toId === $waiting->id);
    }

    public function test_ca_p18_f02_a_c06_el_barrido_ignora_las_partidas_contra_la_ia_y_las_terminadas(): void
    {
        Queue::fake();
        $solo = $this->start($this->player());
        [$friend] = $this->friendMatch();
        GameMatch::whereKey($friend->id)->update(['status' => MatchStatus::Finished->value]);

        $this->travelTo(now()->addMinutes(10));
        $this->sweep();

        $this->assertNull($solo->fresh()->away_channel);
        $this->assertNull($friend->fresh()->away_channel);
        Queue::assertNotPushed(ForfeitIfAway::class);
    }

    public function test_ca_p18_f02_a_c06_el_plazo_de_gracia_sale_de_la_configuracion(): void
    {
        Event::fake([RivalPresenceChanged::class, MatchAdvanced::class]);
        Queue::fake();
        config(['stramers.disconnect_grace_seconds' => 30, 'stramers.presence_timeout_seconds' => 10]);
        [$match, $a, $b] = $this->friendMatch();
        $start = now()->startOfSecond();
        $this->beat($a, $match);

        $this->travelTo($start->copy()->addSeconds(15));
        $this->beat($a, $match);
        $this->sweep();
        Event::assertDispatched(RivalPresenceChanged::class, fn ($e) => $e->away && $e->secondsLeft === 30);

        $this->travelTo($start->copy()->addSeconds(15 + 31));
        $this->sweep();
        $this->assertSame(MatchStatus::Finished, $match->fresh()->status);
    }
}
