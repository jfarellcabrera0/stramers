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
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\Feature\Match\Concerns\BuildsMatchTables;
use Tests\Feature\Progression\Concerns\WinsMatches;
use Tests\TestCase;

/**
 * Recompensa por victoria (CAP11-F02): monedas por dificultad, dentro de la transacción del fin (el tope diario, en MatchRewardCapTest).
 * Usan el Node real. Dobles de test (declarados en cada test): el motor, para forzar un empate o una carrera, y `Wallet`,
 * para un fallo a mitad del fin. Pendiente de integración: dos fines realmente simultáneos (SQLite no lo permite, GAP-016).
 */
class MatchRewardTest extends TestCase
{
    use BuildsMatchTables;
    use RefreshDatabase;
    use WinsMatches;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CardSeeder::class);
    }

    public function test_ca_p11_f02_a_c01_victoria_valida_abona_segun_dificultad_con_movimiento(): void
    {
        // Más los logros de la primera victoria (100) y, en Difícil, de ganar en Difícil (250): v0.2/13.
        foreach (['easy' => [50, 100], 'normal' => [100, 100], 'hard' => [200, 350]] as $difficulty => [$coins, $achievementCoins]) {
            $user = $this->player();
            $before = $user->coins;

            $match = $this->win($user, $difficulty);

            $movement = $this->rewards($user)->sole();
            $this->assertSame([$coins, $before + $coins, CoinReason::MatchReward], [$movement->amount, $movement->balance_after, $movement->reason]);
            $this->assertSame($match->id, $movement->meta['match_id']);
            $this->assertSame($coins, $match->reward_coins);
            $this->assertSame($before + $coins + $achievementCoins, $user->fresh()->coins);
            $this->finish->assertJsonPath('reward', ['coins' => $coins, 'dailyCapReached' => false, 'pack' => 'normal']);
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

        $retry->assertJsonPath('reward', ['coins' => 100, 'dailyCapReached' => false, 'pack' => 'normal']);
        $this->assertSame($coins, $user->fresh()->coins);
        $this->assertSame(1, $this->rewards($user)->count());
    }

    public function test_ca_p11_f02_a_c01_la_pantalla_de_una_partida_terminada_recuerda_la_recompensa(): void
    {
        $user = $this->player();
        $match = $this->win($user);

        $this->actingAs($user)->get("/partidas/{$match->id}")
            ->assertInertia(fn ($page) => $page->where('reward', ['coins' => 100, 'dailyCapReached' => false, 'pack' => 'normal']));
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
            ->assertJsonPath('reward', ['coins' => 0, 'dailyCapReached' => false, 'pack' => null]);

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
            ->assertJsonPath('reward', ['coins' => 0, 'dailyCapReached' => false, 'pack' => null]);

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
