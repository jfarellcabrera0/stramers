<?php

namespace Tests\Feature\Progression;

use App\Enums\MatchStatus;
use App\Models\GameMatch;
use Database\Seeders\CardSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Feature\Match\Concerns\BuildsMatchTables;
use Tests\Feature\Progression\Concerns\WinsMatches;
use Tests\TestCase;

/**
 * Tope diario de victorias recompensadas (CAP11-F02-AC02, OQ-011). Usan el Node real; no hay dobles de test.
 * Pendiente de integración: dos fines realmente simultáneos (SQLite no lo permite, GAP-022).
 */
class MatchRewardCapTest extends TestCase
{
    use BuildsMatchTables;
    use RefreshDatabase;
    use WinsMatches;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CardSeeder::class);
    }

    public function test_ca_p11_f02_a_c02_tope_diario_cuenta_victoria_sin_monedas_y_avisa(): void
    {
        config(['stramers.rewards.daily_cap' => 2]);
        $user = $this->player();
        $this->win($user);
        $this->win($user);
        $coins = $user->fresh()->coins;

        $third = $this->win($user);

        $this->finish->assertJsonPath('over', 'win')->assertJsonPath('reward', ['coins' => 0, 'dailyCapReached' => true, 'pack' => 'normal']);
        // Esta tercera victoria llega a 135 XP y sube al nivel 2: la recompensa de nivel no cuenta para el tope diario (GAP-027).
        $this->assertSame($coins + 200, $user->fresh()->coins);
        $this->assertSame(2, $this->rewards($user)->count());
        $this->assertSame(0, $third->reward_coins);
        $this->assertSame([MatchStatus::Finished, 'win'], [$third->status, $third->result]);
        $this->actingAs($user)->get('/menu')->assertInertia(fn ($page) => $page->where('record.wins', 3)); // la victoria cuenta
    }

    public function test_ca_p11_f02_a_c02_la_victoria_que_alcanza_el_tope_si_cobra_y_no_avisa(): void
    {
        config(['stramers.rewards.daily_cap' => 2]);
        $user = $this->player();
        $this->win($user);

        $this->win($user);

        $this->finish->assertJsonPath('reward', ['coins' => 100, 'dailyCapReached' => false, 'pack' => 'normal']);
    }

    public function test_ca_p11_f02_a_c02_el_tope_es_por_jugador_y_no_cuenta_victorias_sin_recompensa(): void
    {
        config(['stramers.rewards.daily_cap' => 1]);
        $this->win($this->player()); // otro jugador: no gasta mi tope
        $user = $this->player();
        $this->win($user);
        GameMatch::where('user_id', $user->id)->update(['reward_coins' => 0]); // terminada hoy pero sin monedas: no cuenta

        $this->win($user);

        $this->finish->assertJsonPath('reward.coins', 100);
    }

    public function test_ca_p11_f02_a_c02_tope_diario_el_dia_cambia_a_medianoche_de_madrid_no_de_utc(): void
    {
        config(['stramers.rewards.daily_cap' => 1]);
        $user = $this->player();

        // 23:30 en Madrid (CET) = 22:30 UTC: cobra y gasta el tope de ese día.
        Carbon::setTestNow(Carbon::parse('2026-12-01 23:30', 'Europe/Madrid'));
        $this->win($user);
        $this->finish->assertJsonPath('reward.coins', 100);

        // 23:50: mismo día, sin monedas.
        Carbon::setTestNow(Carbon::parse('2026-12-01 23:50', 'Europe/Madrid'));
        $this->win($user);
        $this->finish->assertJsonPath('reward', ['coins' => 0, 'dailyCapReached' => true, 'pack' => 'normal']);

        // 00:10 del día siguiente en Madrid (23:10 UTC, aún el mismo día UTC): el tope empieza de nuevo.
        Carbon::setTestNow(Carbon::parse('2026-12-02 00:10', 'Europe/Madrid'));
        $this->win($user);
        $this->finish->assertJsonPath('reward', ['coins' => 100, 'dailyCapReached' => false, 'pack' => 'normal']);

        Carbon::setTestNow();
    }

    /**
     * Dos fines de partidas distintas del mismo jugador (GAP-021 admite dos `started`), UNO TRAS OTRO, con el tope en 1.
     * No prueba concurrencia: la simultaneidad real (bloqueo de la fila del jugador como primera sentencia del fin) queda
     * pendiente de integración con una BD real; SQLite no ejecuta dos transacciones a la vez (GAP-022).
     */
    public function test_ca_p11_f02_a_c02_dos_fines_seguidos_de_partidas_distintas_solo_cobra_el_primero(): void
    {
        config(['stramers.rewards.daily_cap' => 1]);
        $user = $this->player();
        $first = $this->setUpTable($this->start($user), [], 3, [$this->unit(901, 'xokas', 4, 4)], [], 3);
        $second = $first->replicate();
        $second->forceFill(['seed' => strrev($first->seed)])->save();
        $second = $this->setUpTable($second, [], 3, [$this->unit(901, 'xokas', 4, 4)], [], 3);

        $this->act($user, $first, 1, ['type' => 'attack', 'attacker' => 901, 'target' => 'face'])->assertJsonPath('reward.coins', 100);
        $this->act($user, $second, 1, ['type' => 'attack', 'attacker' => 901, 'target' => 'face'])
            ->assertJsonPath('reward', ['coins' => 0, 'dailyCapReached' => true, 'pack' => 'normal']);

        $this->assertSame(1, $this->rewards($user)->count());
    }

    public function test_ca_p11_f02_a_c02_tope_diario_convierte_a_madrid_aunque_en_ut_c_sea_el_dia_anterior(): void
    {
        config(['stramers.rewards.daily_cap' => 1]);
        $user = $this->player();

        // 00:30 en Madrid = 23:30 UTC del día anterior: cobra.
        Carbon::setTestNow(Carbon::parse('2026-12-02 00:30', 'Europe/Madrid'));
        $this->win($user);
        $this->finish->assertJsonPath('reward.coins', 100);

        // 10:00 del mismo día de Madrid (09:00 UTC, otro día UTC): ya hay una cobrada hoy, sin monedas.
        Carbon::setTestNow(Carbon::parse('2026-12-02 10:00', 'Europe/Madrid'));
        $this->win($user);
        $this->finish->assertJsonPath('reward', ['coins' => 0, 'dailyCapReached' => true, 'pack' => 'normal']);

        Carbon::setTestNow();
    }
}
