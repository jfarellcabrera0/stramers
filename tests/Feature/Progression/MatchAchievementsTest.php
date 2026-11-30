<?php

namespace Tests\Feature\Progression;

use App\Enums\CoinReason;
use App\Enums\MatchStatus;
use App\Models\CoinTransaction;
use App\Models\GameMatch;
use App\Models\User;
use App\Services\Achievements;
use App\Services\MatchLifecycle;
use Database\Seeders\CardSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\Feature\Match\Concerns\BuildsMatchTables;
use Tests\Feature\Progression\Concerns\WinsMatches;
use Tests\TestCase;

/**
 * Logros de partida (CAP14-F01-AC05, v0.2/13): se evalúan con los `stats` que acumula el servidor (Node real) en la
 * transacción del fin. Dobles de test: solo `Achievements` en el caso del fallo a mitad del fin. Pendiente de integración:
 * dos fines simultáneos del mismo jugador (SQLite no lo permite, GAP-016).
 */
class MatchAchievementsTest extends TestCase
{
    use BuildsMatchTables;
    use RefreshDatabase;
    use WinsMatches;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CardSeeder::class);
    }

    /** @return array<int, string> */
    private function unlocked(User $user): array
    {
        return app(Achievements::class)->unlockedAt($user)->keys()->sort()->values()->all();
    }

    private function rewardsOf(User $user, string $slug)
    {
        return CoinTransaction::where('user_id', $user->id)->where('reason', CoinReason::Achievement->value)->where('meta->achievement', $slug);
    }

    /** Partida válida ya ganada, sin pasar por el servidor (para llegar a 10 o 50 victorias). */
    private function seedWins(User $user, int $count): void
    {
        for ($i = 0; $i < $count; $i++) {
            GameMatch::forceCreate([
                'user_id' => $user->id, 'result' => 'win', 'turns' => 5, 'seed' => 1000 + $user->id * 1000 + GameMatch::count(), 'status' => 'finished',
                'difficulty' => 'normal', 'last_response' => ['seq' => 1], 'finished_at' => now(),
            ]);
        }
    }

    /** Pone los viewers del jugador en la mesa montada. */
    private function withViewers(GameMatch $match, int $viewers): GameMatch
    {
        $state = $match->state;
        $state['channels'][0]['viewers'] = $viewers;
        $match->state = $state;
        $match->save();

        return $match->fresh();
    }

    /**
     * Deja a la IA sin mano ni mazo: en su turno no puede jugar nada (solo sufre fatiga), así que el resultado no depende
     * de la semilla ni de lo que robe. Independiente del generador de semillas.
     */
    private function withIdleAi(GameMatch $match): GameMatch
    {
        $state = $match->state;
        $state['channels'][1]['hand'] = [];
        $state['channels'][1]['deck'] = [];
        $match->state = $state;
        $match->save();

        return $match->fresh();
    }

    public function test_ca_p14_f01_a_c05_ganar_en_dificil_desbloquea(): void
    {
        $user = $this->player();

        $this->win($user, 'hard');

        $this->assertSame(['primera_victoria', 'victoria_dificil'], $this->unlocked($user));
        $this->assertSame(250, $this->rewardsOf($user, 'victoria_dificil')->sole()->amount);
        $slugs = collect($this->finish->json('achievements'))->pluck('slug')->sort()->values()->all();
        $this->assertSame(['primera_victoria', 'victoria_dificil'], $slugs);
        $this->assertContains('Logro desbloqueado: Duro de roer', $user->notifications()->get()->where('data.kind', 'achievement')->pluck('data.text')->all());
    }

    public function test_ca_p14_f01_a_c05_ganar_en_normal_no_da_el_de_dificil(): void
    {
        $user = $this->player();

        $this->win($user, 'normal');

        $this->assertSame(['primera_victoria'], $this->unlocked($user));
    }

    public function test_ca_p14_f01_a_c05_victorias_acumuladas_1_10_y_50(): void
    {
        $user = $this->player();
        $this->seedWins($user, 8);
        $this->win($user); // 9.ª: aún no
        $this->assertSame(['primera_victoria'], $this->unlocked($user)); // la primera la concede el fin, no las sembradas

        $this->win($user); // 10.ª
        $this->assertContains('diez_victorias', $this->unlocked($user));
        $this->assertNotContains('cincuenta_victorias', $this->unlocked($user));

        $this->seedWins($user, 38); // 48
        $this->win($user); // 49
        $this->assertNotContains('cincuenta_victorias', $this->unlocked($user));
        $this->win($user); // 50
        $this->assertContains('cincuenta_victorias', $this->unlocked($user));
        $this->assertSame(1, $this->rewardsOf($user, 'cincuenta_victorias')->count());
    }

    public function test_ca_p14_f01_a_c05_logros_de_partida_desde_stats_del_servidor(): void
    {
        // Récord de TheGrefg: al empezar su siguiente turno cumple 3 y gana. La IA, sin mano ni mazo, no puede eliminarlo antes.
        $user = $this->player();
        $match = $this->withIdleAi($this->setUpTable($this->start($user), [], 1, [['grefg' => 2] + $this->unit(901, 'grefg', 5, 5)], [], 20));
        $this->act($user, $match, 1, ['type' => 'endTurn'])->assertOk()->assertJsonPath('over', 'win');
        $this->assertTrue($match->fresh()->stats['grefgRecord']);
        $this->assertContains('record_grefg', $this->unlocked($user));
        $this->assertSame(250, $this->rewardsOf($user, 'record_grefg')->sole()->amount);
        $this->assertNotContains('combo_illojuan', $this->unlocked($user));
        $this->assertNotContains('remontada', $this->unlocked($user));

        // Vuelta épica (slug `remontada`): 10 viewers por detrás (5 contra 15) y gana en el mismo turno.
        $user2 = $this->player();
        $match = $this->withViewers($this->setUpTable($this->start($user2), [], 3, [$this->unit(901, 'xokas', 15, 4)], [], 15), 5);
        $this->act($user2, $match, 1, ['type' => 'attack', 'attacker' => 901, 'target' => 'face'])->assertOk()->assertJsonPath('over', 'win');
        $this->assertSame(10, $match->fresh()->stats['maxDeficitOvercome']);
        $this->assertContains('remontada', $this->unlocked($user2));
        $this->assertSame(500, $this->rewardsOf($user2, 'remontada')->sole()->amount);

        // Con 9 de diferencia no basta.
        $user3 = $this->player();
        $match = $this->withViewers($this->setUpTable($this->start($user3), [], 3, [$this->unit(901, 'xokas', 15, 4)], [], 15), 6);
        $this->act($user3, $match, 1, ['type' => 'attack', 'attacker' => 901, 'target' => 'face'])->assertOk()->assertJsonPath('over', 'win');
        $this->assertSame(9, $match->fresh()->stats['maxDeficitOvercome']);
        $this->assertNotContains('remontada', $this->unlocked($user3));
    }

    /** GAP-012: el logro de remontar (slug `remontada`, inmutable) se muestra como «Vuelta épica», sin chocar con el término `comeback`. */
    public function test_logro_remontar_se_muestra_como_vuelta_epica(): void
    {
        $this->assertSame('remontada', app(Achievements::class)->find('remontada')['slug']);
        $this->assertSame('Vuelta épica', app(Achievements::class)->find('remontada')['name']);

        $user = $this->player();
        $match = $this->withViewers($this->setUpTable($this->start($user), [], 3, [$this->unit(901, 'xokas', 15, 4)], [], 15), 5);
        $response = $this->act($user, $match, 1, ['type' => 'attack', 'attacker' => 901, 'target' => 'face'])->assertOk();

        $this->assertContains('Vuelta épica', collect($response->json('achievements'))->pluck('name')->all());
        $this->assertContains('Logro desbloqueado: Vuelta épica', $user->notifications()->get()->where('data.kind', 'achievement')->pluck('data.text')->all());
        $this->assertNotContains('Remontada', collect($response->json('achievements'))->pluck('name')->all());
    }

    public function test_ca_p14_f01_a_c05_combo_de_illojuan_se_concede_al_terminar_la_partida(): void
    {
        $user = $this->player();
        $match = $this->setUpTable($this->start($user), ['lmd'], 6, [$this->unit(901, 'camera', 2, 4), $this->unit(902, 'xokas', 15, 4)], [], 15);

        $this->act($user, $match, 1, ['type' => 'play', 'handIndex' => 0, 'targets' => []])->assertOk();
        $this->assertSame([], $this->unlocked($user)); // la partida sigue: los logros llegan con el fin

        $this->act($user, $match, 2, ['type' => 'attack', 'attacker' => 902, 'target' => 'face'])->assertOk()->assertJsonPath('over', 'win');
        $this->assertTrue($match->fresh()->stats['illoCombo']);
        $this->assertContains('combo_illojuan', $this->unlocked($user));
        $this->assertSame(250, $this->rewardsOf($user, 'combo_illojuan')->sole()->amount);
    }

    public function test_ca_p14_f01_a_c05_la_ia_no_da_logros_con_su_record(): void
    {
        $user = $this->player();
        $match = $this->withViewers($this->setUpTable($this->start($user), [], 1, [], [['grefg' => 2] + $this->unit(902, 'grefg', 5, 5)], 20), 1);

        $this->act($user, $match, 1, ['type' => 'endTurn'])->assertOk()->assertJsonPath('over', 'lose');

        $this->assertSame([], $this->unlocked($user));
        $this->assertFalse($match->fresh()->stats['grefgRecord']);
        $this->assertSame(0, $match->fresh()->stats['maxDeficitOvercome']); // solo cuenta si se gana
    }

    public function test_ca_p14_f01_a_c05_partida_abandonada_no_desbloquea(): void
    {
        $user = $this->player();

        // Abandonada a las 24 h.
        $stale = $this->start($user);
        GameMatch::whereKey($stale->id)->update(['created_at' => now()->subHours(25)]);
        $this->assertSame(1, app(MatchLifecycle::class)->abandonStale($user));

        // Caducada sin marcar: la acción ganadora no la termina.
        $late = $this->setUpTable($this->start($user), [], 3, [$this->unit(901, 'xokas', 15, 4)], [], 3);
        GameMatch::whereKey($late->id)->update(['created_at' => now()->subHours(25), 'difficulty' => 'hard']);
        $this->act($user, $late, 1, ['type' => 'attack', 'attacker' => 901, 'target' => 'face'])->assertStatus(409);

        // Heredada de v0.1: ganada, sin estado de servidor.
        GameMatch::forceCreate(['user_id' => $user->id, 'result' => 'win', 'turns' => 5, 'seed' => 7, 'status' => 'finished', 'difficulty' => 'hard']);

        $this->assertSame([], $this->unlocked($user));
        $this->assertSame(0, CoinTransaction::where('user_id', $user->id)->where('reason', CoinReason::Achievement->value)->count());
    }

    /** Pone la mesa en la que el jugador pierde al pasar turno: 1 viewer y un creador rival que lo remata. */
    private function lossTable(User $user, array $hand = [], array $mine = [], int $bits = 1): GameMatch
    {
        return $this->withViewers($this->setUpTable($this->start($user), $hand, $bits, $mine, [$this->unit(902, 'xokas', 9, 9)]), 1);
    }

    public function test_ca_p14_f01_a_c05_una_derrota_no_desbloquea_victorias_ni_dificil(): void
    {
        $user = $this->player();
        $this->seedWins($user, 1); // con una victoria válida, «primera victoria» se concedería si la condición no exigiera ganar esta partida
        $match = $this->lossTable($user);
        GameMatch::whereKey($match->id)->update(['difficulty' => 'hard']);

        $this->act($user, $match->fresh(), 1, ['type' => 'endTurn'])->assertOk()->assertJsonPath('over', 'lose')->assertJsonPath('achievements', []);

        $this->assertSame([], $this->unlocked($user));
    }

    public function test_ca_p14_f01_a_c05_el_combo_se_concede_aunque_se_pierda(): void
    {
        $user = $this->player();
        $match = $this->lossTable($user, ['lmd'], [$this->unit(901, 'camera', 2, 4)], 6);

        $this->act($user, $match, 1, ['type' => 'play', 'handIndex' => 0, 'targets' => []])->assertOk();
        $this->act($user, $match, 2, ['type' => 'endTurn'])->assertOk()->assertJsonPath('over', 'lose');

        $this->assertSame(['combo_illojuan'], $this->unlocked($user)); // GAP-029 (2)
    }

    public function test_ca_p14_f01_a_c05_abandonadas_y_heredadas_no_cuentan_como_victorias(): void
    {
        $user = $this->player();
        for ($i = 0; $i < 5; $i++) { // heredadas de v0.1: ganadas, sin estado de servidor
            GameMatch::forceCreate(['user_id' => $user->id, 'result' => 'win', 'turns' => 5, 'seed' => 5000 + $i, 'status' => 'finished', 'difficulty' => 'normal']);
        }
        for ($i = 0; $i < 4; $i++) { // abandonadas con un resultado de ganada
            GameMatch::forceCreate(['user_id' => $user->id, 'result' => 'win', 'turns' => 5, 'seed' => 6000 + $i, 'status' => 'abandoned', 'difficulty' => 'normal', 'last_response' => ['seq' => 1]]);
        }

        $this->win($user); // la décima «victoria» solo lo sería contando las 9 anteriores

        $this->assertSame(['primera_victoria'], $this->unlocked($user));
    }

    public function test_ca_p14_f01_a_c05_reintento_y_recarga_recuperan_los_logros_sin_pagar_dos_veces(): void
    {
        $user = $this->player();
        $match = $this->win($user, 'hard');
        $coins = $user->fresh()->coins;
        $expected = $this->finish->json('achievements');
        $this->assertCount(2, $expected);

        $retry = $this->act($user, $match, 2, ['type' => 'attack', 'attacker' => 901, 'target' => 'face'])->assertOk();
        $this->assertSame($expected, $retry->json('achievements'));

        $this->actingAs($user)->get("/partidas/{$match->id}")->assertInertia(fn ($page) => $page->where('achievements', $expected));

        $this->assertSame($coins, $user->fresh()->coins);
        $this->assertSame(1, $this->rewardsOf($user, 'victoria_dificil')->count());
    }

    public function test_ca_p14_f01_a_c05_el_navegador_no_envia_ni_recibe_stats(): void
    {
        $user = $this->player();
        $match = $this->setUpTable($this->start($user), [], 3, [$this->unit(901, 'xokas', 4, 4)], [], 3);

        // Un `stats` enviado por el navegador no pasa la validación y nunca llega a la partida.
        $this->act($user, $match, 1, ['type' => 'attack', 'attacker' => 901, 'target' => 'face', 'stats' => ['grefgRecord' => true]])->assertStatus(422);
        $response = $this->postJson("/partidas/{$match->id}/acciones", [
            'seq' => 1, 'stats' => ['grefgRecord' => true, 'illoCombo' => true],
            'action' => ['type' => 'attack', 'attacker' => 901, 'target' => 'face'],
        ])->assertOk();

        $this->assertArrayNotHasKey('stats', $response->json());
        $this->assertArrayNotHasKey('tally', $response->json());
        $this->assertFalse($match->fresh()->stats['grefgRecord']);
        $this->assertFalse($match->fresh()->stats['illoCombo']);
        $this->assertSame(['primera_victoria'], $this->unlocked($user));

        $this->actingAs($user)->get("/partidas/{$match->id}")->assertInertia(fn ($page) => $page->missing('stats')->missing('tally'));
    }

    /** Doble de test: `Achievements` lanza. Sin nada pendiente de integración: la transacción es la real de sqlite. */
    public function test_ca_p14_f01_a_c05_si_falla_el_desbloqueo_el_fin_se_deshace(): void
    {
        $user = $this->player();
        $match = $this->setUpTable($this->start($user), [], 3, [$this->unit(901, 'xokas', 4, 4)], [], 3);
        $coins = $user->coins;
        $this->app->instance(Achievements::class, new class extends Achievements
        {
            public function unlock(User $user, string $slug): bool
            {
                throw new RuntimeException('fallo');
            }
        });

        $this->withoutExceptionHandling();
        try {
            $this->act($user, $match, 1, ['type' => 'attack', 'attacker' => 901, 'target' => 'face']);
            $this->fail('Debía fallar');
        } catch (RuntimeException) {
        }

        $this->assertSame(MatchStatus::Started, $match->fresh()->status);
        $this->assertSame($coins, $user->fresh()->coins);
        $this->assertSame(0, $user->fresh()->xp);
    }
}
