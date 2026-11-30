<?php

namespace Tests\Feature\Progression;

use App\Enums\CoinReason;
use App\Enums\MatchStatus;
use App\Models\CoinTransaction;
use App\Models\GameMatch;
use App\Models\User;
use App\Services\MatchEngine;
use App\Services\Wallet;
use Database\Seeders\CardSeeder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\Feature\Match\Concerns\BuildsMatchTables;
use Tests\Feature\Progression\Concerns\WinsMatches;
use Tests\TestCase;

/**
 * Subir de nivel da monedas y se celebra en el fin (CAP13-F01-AC03, OQ-014, GAP-016, GAP-022, GAP-027).
 * Usan el Node real. Dobles de test: el motor, para forzar una carrera, y `Wallet`, para un fallo a mitad del fin.
 * Pendiente de integración: dos fines simultáneos del mismo jugador (SQLite no lo permite, GAP-016).
 */
class LevelUpTest extends TestCase
{
    use BuildsMatchTables;
    use RefreshDatabase;
    use WinsMatches;

    /** XP que da el nivel 50 con la tabla de OQ-014 (100 x 49 x 50 / 2). */
    private const TOP = 122500;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CardSeeder::class);
    }

    private function playerWithXp(int $xp): User
    {
        $user = $this->player();
        $user->forceFill(['xp' => $xp, 'level' => 1])->save();

        return $user->fresh();
    }

    /** @return Builder<CoinTransaction> */
    private function levelUps(User $user): Builder
    {
        return CoinTransaction::where('user_id', $user->id)->where('reason', CoinReason::LevelUp->value);
    }

    public function test_ca_p13_f01_a_c03_subir_un_nivel_abona_y_muestra(): void
    {
        $user = $this->playerWithXp(95);
        $before = $user->coins;

        $this->win($user, 'easy'); // +30 XP -> 125: nivel 2; victoria fácil: +50 monedas

        $this->finish->assertJsonPath('levelUp', ['from' => 1, 'level' => 2, 'levels' => [2], 'coins' => 200]);
        $move = $this->levelUps($user)->sole();
        $this->assertSame([200, 2], [$move->amount, $move->meta['level']]);
        $this->assertSame($before + 50 + 200 + 100, $user->fresh()->coins); // +100: logro de la primera victoria (v0.2/13)
        $this->assertSame(2, $user->fresh()->level);
    }

    public function test_ca_p13_f01_a_c03_sin_subida_no_hay_levelup_ni_movimiento(): void
    {
        $user = $this->playerWithXp(0);

        $this->win($user, 'easy'); // 30 XP: sigue en el nivel 1

        $this->finish->assertJsonPath('levelUp', null);
        $this->assertSame(0, $this->levelUps($user)->count());
    }

    public function test_ca_p13_f01_a_c03_cruzar_dos_niveles_abona_ambos(): void
    {
        config(['stramers.xp.base.win' => 250]); // normal: 375 XP; 95 + 375 = 470: del nivel 1 al 3 (umbral 300; el 4 es 600)
        $user = $this->playerWithXp(95);
        $before = $user->coins;

        $this->win($user);

        $this->finish->assertJsonPath('levelUp', ['from' => 1, 'level' => 3, 'levels' => [2, 3], 'coins' => 400]);
        $this->assertSame([2, 3], $this->levelUps($user)->orderBy('id')->get()->map(fn ($m) => $m->meta['level'])->all());
        $this->assertSame([200, 200], $this->levelUps($user)->orderBy('id')->pluck('amount')->all());
        $this->assertSame($before + 100 + 400 + 100, $user->fresh()->coins); // +100: logro de la primera victoria (v0.2/13)
    }

    public function test_ca_p13_f01_a_c03_la_recompensa_de_nivel_sale_de_la_configuracion(): void
    {
        config(['stramers.xp.level_reward' => 75]);
        $user = $this->playerWithXp(95);

        $this->win($user, 'easy');

        $this->finish->assertJsonPath('levelUp.coins', 75);
        $this->assertSame(75, $this->levelUps($user)->sole()->amount);
    }

    public function test_ca_p13_f01_a_c03_recompensa_cero_celebra_pero_no_abona(): void
    {
        config(['stramers.xp.level_reward' => 0]); // «pueden ser 0»
        $user = $this->playerWithXp(95);

        $this->win($user, 'easy');

        $this->finish->assertJsonPath('levelUp', ['from' => 1, 'level' => 2, 'levels' => [2], 'coins' => 0]);
        $this->assertSame(0, $this->levelUps($user)->count());
    }

    public function test_nivel_maximo_no_abona_mas(): void
    {
        $user = $this->playerWithXp(self::TOP - 10);

        $this->win($user, 'easy'); // cruza al nivel 50 (49 -> 50): un solo pago
        $this->finish->assertJsonPath('levelUp', ['from' => 49, 'level' => 50, 'levels' => [50], 'coins' => 200]);
        $this->assertSame(1, $this->levelUps($user)->count());

        // Ya en el máximo, esta XP supera el umbral del nivel 51 (127 500): sin el tope pagaría. La XP sigue, no hay más niveles.
        config(['stramers.xp.base.win' => 10000]);
        $this->win($user, 'easy');
        $this->finish->assertJsonPath('levelUp', null);
        $this->assertSame(1, $this->levelUps($user)->count());
        $this->assertSame(50, $user->fresh()->level);
    }

    public function test_nivel_maximo_no_abona_mas_aunque_la_xp_sobrepase_el_tope(): void
    {
        config(['stramers.xp.base.win' => 1000000]);
        $user = $this->playerWithXp(0);

        $this->win($user, 'easy'); // del nivel 1 al 50 de golpe: 49 niveles nuevos, ninguno más

        $this->finish->assertJsonPath('levelUp.level', 50)->assertJsonPath('levelUp.coins', 49 * 200);
        $this->assertSame(49, $this->levelUps($user)->count());
        $this->assertSame(50, $user->fresh()->level);
    }

    public function test_ca_p13_f01_a_c03_un_solo_pago_por_partida_y_el_reintento_y_la_recarga_lo_recuerdan(): void
    {
        $user = $this->playerWithXp(95);
        $match = $this->win($user, 'easy');
        $coins = $user->fresh()->coins;

        $this->act($user, $match, 2, ['type' => 'attack', 'attacker' => 901, 'target' => 'face'])
            ->assertOk()->assertJsonPath('levelUp.level', 2);
        $this->actingAs($user)->get("/partidas/{$match->id}")->assertInertia(fn ($page) => $page->where('levelUp.level', 2)->where('levelUp.coins', 200));

        $this->assertSame(1, $this->levelUps($user)->count());
        $this->assertSame($coins, $user->fresh()->coins);
    }

    /** Doble de test: otra petición termina la partida mientras esta ejecuta el motor (GAP-016). */
    public function test_ca_p13_f01_a_c03_la_peticion_que_pierde_la_carrera_del_fin_no_abona_nivel(): void
    {
        $user = $this->playerWithXp(95);
        $match = $this->setUpTable($this->start($user), [], 3, [$this->unit(901, 'xokas', 4, 4)], [], 3);
        $engine = new class extends MatchEngine
        {
            public int $matchId = 0;

            public function act(array $snapshot, array $state, array $action, string $difficulty): array
            {
                $result = parent::act($snapshot, $state, $action, $difficulty);
                GameMatch::whereKey($this->matchId)->update([
                    'seq' => 5, 'status' => 'finished', 'result' => 'win',
                    'last_response' => json_encode(['seq' => 5, 'ganadora' => true]),
                ]);

                return $result;
            }
        };
        $engine->matchId = $match->id;
        $this->app->instance(MatchEngine::class, $engine);

        $this->act($user, $match, 1, ['type' => 'attack', 'attacker' => 901, 'target' => 'face'])->assertStatus(409);

        $this->assertSame(0, $this->levelUps($user)->count(), 'La que pierde la carrera no abona el nivel.');
        $this->assertSame(95, $user->fresh()->xp);
    }

    /** Doble de test: `Wallet` falla al abonar el SEGUNDO nivel, con el primero ya escrito; todo el fin se deshace. */
    public function test_ca_p13_f01_a_c03_si_el_pago_del_nivel_falla_el_fin_se_deshace(): void
    {
        config(['stramers.xp.base.win' => 250]); // normal: 375 XP; 95 + 375 = 470: niveles 2 y 3
        $user = $this->playerWithXp(95);
        $coins = $user->coins;
        $match = $this->setUpTable($this->start($user), [], 3, [$this->unit(901, 'xokas', 4, 4)], [], 3);
        $this->app->instance(Wallet::class, new class extends Wallet
        {
            public int $paid = 0;

            public function credit(User $user, int $amount, CoinReason $reason, ?array $meta = null): CoinTransaction
            {
                if ($reason === CoinReason::LevelUp && ($meta['level'] ?? 0) === 3) {
                    throw new RuntimeException('Fallo del pago');
                }
                $this->paid++;

                return parent::credit($user, $amount, $reason, $meta);
            }
        });
        $this->withoutExceptionHandling();

        try {
            $this->act($user, $match, 1, ['type' => 'attack', 'attacker' => 901, 'target' => 'face']);
            $this->fail('El fallo del pago debe propagarse.');
        } catch (RuntimeException) {
            // esperado
        }

        $this->assertSame(1, app(Wallet::class)->paid, 'El nivel 2 llegó a abonarse antes del fallo.');
        $fresh = $match->fresh();
        $this->assertSame([MatchStatus::Started, 0, null], [$fresh->status, $fresh->seq, $fresh->result]);
        $this->assertSame([95, 1, $coins], [$user->fresh()->xp, $user->fresh()->level, $user->fresh()->coins]);
        $this->assertSame(0, $this->levelUps($user)->count(), 'El abono ya escrito se deshace.');
    }

    public function test_ca_p13_f01_a_c03_el_nivel_se_calcula_con_la_xp_y_no_con_el_nivel_guardado(): void
    {
        // GAP-026: `level` guardado puede estar desfasado; la subida se mide con la XP.
        $user = $this->playerWithXp(150); // ya está en el nivel 2 por XP, con `level` = 1 guardado

        $this->win($user, 'easy'); // 180: sigue en el 2

        $this->finish->assertJsonPath('levelUp', null);
        $this->assertSame(0, $this->levelUps($user)->count());
    }
}
