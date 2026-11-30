<?php

namespace Tests\Feature\Progression;

use App\Enums\CoinReason;
use App\Enums\MatchStatus;
use App\Models\CoinTransaction;
use App\Models\GameMatch;
use App\Models\User;
use App\Services\MatchEngine;
use App\Services\MatchLifecycle;
use App\Services\Wallet;
use Database\Seeders\CardSeeder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Testing\TestResponse;
use RuntimeException;
use Tests\Feature\Match\Concerns\BuildsMatchTables;
use Tests\TestCase;

/**
 * Recompensa por victoria (CAP11-F02): monedas por dificultad con tope diario, dentro de la transacción del fin.
 * Usan el Node real. Dobles de test (declarados en cada test): el motor, para forzar un empate o una carrera, y `Wallet`,
 * para un fallo a mitad del fin. Pendiente de integración: dos fines realmente simultáneos (SQLite no lo permite, GAP-016).
 */
class MatchRewardTest extends TestCase
{
    use BuildsMatchTables;
    use RefreshDatabase;

    /** Respuesta del último ataque ganador de `win()`. */
    private TestResponse $finish;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CardSeeder::class);
    }

    /** Deja una partida a un ataque de ganar y la gana por el servidor. */
    private function win(User $user, string $difficulty = 'normal'): GameMatch
    {
        $match = $this->start($user);
        GameMatch::whereKey($match->id)->update(['difficulty' => $difficulty]);
        $match = $this->setUpTable($match->fresh(), ['espectador'], 3, [$this->unit(901, 'xokas', 4, 4)], [], 3);
        $this->act($user, $match, 1, ['type' => 'play', 'handIndex' => 0, 'targets' => []])->assertOk();
        $this->finish = $this->act($user, $match, 2, ['type' => 'attack', 'attacker' => 901, 'target' => 'face'])->assertOk();

        return $match->fresh();
    }

    /** @return Builder<CoinTransaction> */
    private function rewards(User $user): Builder
    {
        return CoinTransaction::where('user_id', $user->id)->where('reason', CoinReason::MatchReward->value);
    }

    public function test_ca_p11_f02_a_c01_victoria_valida_abona_recompensa(): void
    {
        $user = $this->player();
        $before = $user->coins;

        $match = $this->win($user);

        $this->assertSame($before + 100, $user->fresh()->coins);
        $this->assertSame(100, $match->reward_coins);
    }

    public function test_ca_p11_f02_a_c01_victoria_valida_abona_segun_dificultad_con_movimiento(): void
    {
        foreach (['easy' => 50, 'normal' => 100, 'hard' => 200] as $difficulty => $coins) {
            $user = $this->player();
            $before = $user->coins;

            $match = $this->win($user, $difficulty);

            $movement = $this->rewards($user)->sole();
            $this->assertSame([$coins, $before + $coins, CoinReason::MatchReward], [$movement->amount, $movement->balance_after, $movement->reason]);
            $this->assertSame($match->id, $movement->meta['match_id']);
            $this->assertSame($coins, $match->reward_coins);
            $this->assertSame($before + $coins, $user->fresh()->coins);
            $this->finish->assertJsonPath('reward', ['coins' => $coins, 'dailyCapReached' => false]);
        }
    }

    public function test_ca_p11_f02_a_c01_los_importes_salen_de_la_configuracion(): void
    {
        config(['stramers.rewards.coins.normal' => 7]);
        $user = $this->player();

        $this->win($user);

        $this->assertSame(7, $this->rewards($user)->sole()->amount);
    }

    public function test_ca_p11_f02_a_c01_reenviar_el_ultimo_seq_devuelve_la_misma_recompensa_sin_pagar_dos_veces(): void
    {
        $user = $this->player();
        $match = $this->win($user);
        $coins = $user->fresh()->coins;

        $retry = $this->act($user, $match, 2, ['type' => 'attack', 'attacker' => 901, 'target' => 'face'])->assertOk();

        $retry->assertJsonPath('reward', ['coins' => 100, 'dailyCapReached' => false]);
        $this->assertSame($coins, $user->fresh()->coins);
        $this->assertSame(1, $this->rewards($user)->count());
    }

    public function test_ca_p11_f02_a_c01_la_pantalla_de_una_partida_terminada_recuerda_la_recompensa(): void
    {
        $user = $this->player();
        $match = $this->win($user);

        $this->actingAs($user)->get("/partidas/{$match->id}")
            ->assertInertia(fn ($page) => $page->where('reward', ['coins' => 100, 'dailyCapReached' => false]));
    }

    public function test_ca_p11_f02_a_c02_tope_diario_cuenta_victoria_sin_monedas_y_avisa(): void
    {
        config(['stramers.rewards.daily_cap' => 2]);
        $user = $this->player();
        $this->win($user);
        $this->win($user);
        $coins = $user->fresh()->coins;

        $third = $this->win($user);

        $this->finish->assertJsonPath('over', 'win')->assertJsonPath('reward', ['coins' => 0, 'dailyCapReached' => true]);
        $this->assertSame($coins, $user->fresh()->coins);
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

        $this->finish->assertJsonPath('reward', ['coins' => 100, 'dailyCapReached' => false]);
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
        $this->finish->assertJsonPath('reward', ['coins' => 0, 'dailyCapReached' => true]);

        // 00:10 del día siguiente en Madrid (23:10 UTC, aún el mismo día UTC): el tope empieza de nuevo.
        Carbon::setTestNow(Carbon::parse('2026-12-02 00:10', 'Europe/Madrid'));
        $this->win($user);
        $this->finish->assertJsonPath('reward', ['coins' => 100, 'dailyCapReached' => false]);

        Carbon::setTestNow();
    }

    /**
     * Dos fines de partidas distintas del mismo jugador (GAP-021 admite dos `started`), uno tras otro, con el tope en 1.
     * La simultaneidad real queda pendiente de integración: SQLite no ejecuta dos transacciones a la vez y no puede
     * probar el bloqueo de la fila del jugador con el que `Progression` serializa el recuento.
     */
    public function test_ca_p11_f02_a_c02_el_tope_resiste_dos_fines_de_partidas_distintas_del_mismo_jugador(): void
    {
        config(['stramers.rewards.daily_cap' => 1]);
        $user = $this->player();
        $first = $this->setUpTable($this->start($user), [], 3, [$this->unit(901, 'xokas', 4, 4)], [], 3);
        $second = $first->replicate();
        $second->forceFill(['seed' => $first->seed + 1])->save();
        $second = $this->setUpTable($second, [], 3, [$this->unit(901, 'xokas', 4, 4)], [], 3);

        $this->act($user, $first, 1, ['type' => 'attack', 'attacker' => 901, 'target' => 'face'])->assertJsonPath('reward.coins', 100);
        $this->act($user, $second, 1, ['type' => 'attack', 'attacker' => 901, 'target' => 'face'])
            ->assertJsonPath('reward', ['coins' => 0, 'dailyCapReached' => true]);

        $this->assertSame(1, $this->rewards($user)->count());
    }

    public function test_ca_p11_f02_a_c03_derrota_empate_y_abandonada_no_dan_monedas(): void
    {
        $user = $this->player();
        $before = $user->coins;

        // Derrota: el único creador del rival remata los viewers del jugador en su turno.
        $lost = $this->setUpTable($this->start($user), [], 1, [], [$this->unit(902, 'xokas', 9, 9)]);
        $state = $lost->state;
        $state['channels'][0]['viewers'] = 1;
        $lost->state = $state;
        $lost->save();
        $this->act($user, $lost, 1, ['type' => 'endTurn'])->assertOk()->assertJsonPath('over', 'lose')
            ->assertJsonPath('reward', ['coins' => 0, 'dailyCapReached' => false]);

        // Abandonada: caduca a las 24 h.
        $stale = $this->start($user);
        GameMatch::whereKey($stale->id)->update(['created_at' => now()->subHours(25)]);
        $this->assertSame(1, app(MatchLifecycle::class)->abandonStale($user));

        $this->assertSame(0, $this->rewards($user)->count());
        $this->assertSame([0, 0], [$lost->fresh()->reward_coins, $stale->fresh()->reward_coins]);
        $this->assertSame($before, $user->fresh()->coins);
    }

    /** Doble de test: el motor declara empate (uno real exige que los dos canales caigan a la vez). */
    public function test_ca_p11_f02_a_c03_un_empate_no_da_monedas(): void
    {
        $user = $this->player();
        $match = $this->start($user);
        $this->app->instance(MatchEngine::class, new class extends MatchEngine
        {
            public function act(array $snapshot, array $state, array $action, string $difficulty): array
            {
                return [...parent::act($snapshot, $state, $action, $difficulty), 'over' => 'draw'];
            }
        });
        $before = $user->coins;

        $this->act($user, $match, 1, ['type' => 'endTurn'])->assertOk()->assertJsonPath('over', 'draw')
            ->assertJsonPath('reward', ['coins' => 0, 'dailyCapReached' => false]);

        $fresh = $match->fresh();
        $this->assertSame([MatchStatus::Finished, 'draw', 0], [$fresh->status, $fresh->result, $fresh->reward_coins]);
        $this->assertSame($before, $user->fresh()->coins);
        $this->assertSame(0, $this->rewards($user)->count());
    }

    /** Doble de test: otra petición termina y cobra la partida mientras esta ejecuta el motor (GAP-016). */
    public function test_ca_p11_f02_a_c01_la_peticion_que_pierde_la_carrera_del_fin_no_cobra(): void
    {
        $user = $this->player();
        $match = $this->setUpTable($this->start($user), [], 3, [$this->unit(901, 'xokas', 4, 4)], [], 3);
        $engine = new class extends MatchEngine
        {
            public int $matchId = 0;

            public function act(array $snapshot, array $state, array $action, string $difficulty): array
            {
                $result = parent::act($snapshot, $state, $action, $difficulty);
                GameMatch::whereKey($this->matchId)->update([
                    'seq' => 5, 'status' => 'finished', 'result' => 'win', 'reward_coins' => 100,
                    'last_response' => json_encode(['seq' => 5, 'ganadora' => true]),
                ]);

                return $result;
            }
        };
        $engine->matchId = $match->id;
        $this->app->instance(MatchEngine::class, $engine);
        $before = $user->coins;

        $this->act($user, $match, 1, ['type' => 'attack', 'attacker' => 901, 'target' => 'face'])->assertStatus(409);

        $this->assertSame(0, $this->rewards($user)->count(), 'La que pierde la carrera no cobra.');
        $this->assertSame($before, $user->fresh()->coins);
    }

    /** Doble de test: `Wallet` falla a mitad del fin; el fin y la recompensa son una sola transacción. */
    public function test_ca_p11_f02_a_c01_si_el_pago_falla_el_fin_se_deshace(): void
    {
        $user = $this->player();
        $match = $this->setUpTable($this->start($user), [], 3, [$this->unit(901, 'xokas', 4, 4)], [], 3);
        $this->app->instance(Wallet::class, new class extends Wallet
        {
            public function credit(User $user, int $amount, CoinReason $reason, ?array $meta = null): CoinTransaction
            {
                throw new RuntimeException('Fallo del pago');
            }
        });
        $this->withoutExceptionHandling();

        try {
            $this->act($user, $match, 1, ['type' => 'attack', 'attacker' => 901, 'target' => 'face']);
            $this->fail('El fallo del pago debe propagarse.');
        } catch (RuntimeException) {
            // esperado
        }

        $fresh = $match->fresh();
        $this->assertSame([MatchStatus::Started, 0, null], [$fresh->status, $fresh->seq, $fresh->result], 'El fin se deshace con el pago.');
    }

    public function test_ca_p11_f02_a_c03_una_partida_caducada_sin_marcar_no_termina_ni_cobra(): void
    {
        $user = $this->player();
        $match = $this->setUpTable($this->start($user), [], 3, [$this->unit(901, 'xokas', 4, 4)], [], 3);
        GameMatch::whereKey($match->id)->update(['created_at' => now()->subHours(25)]);
        $before = $user->coins;

        $this->act($user, $match, 1, ['type' => 'attack', 'attacker' => 901, 'target' => 'face'])->assertStatus(409);

        $this->assertSame(MatchStatus::Abandoned, $match->fresh()->status);
        $this->assertSame(0, $this->rewards($user)->count());
        $this->assertSame($before, $user->fresh()->coins);
    }
}
