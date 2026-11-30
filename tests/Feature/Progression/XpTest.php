<?php

namespace Tests\Feature\Progression;

use App\Enums\MatchStatus;
use App\Models\GameMatch;
use App\Models\User;
use App\Services\MatchEngine;
use App\Services\MatchLifecycle;
use App\Services\Progression;
use Database\Seeders\CardSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Match\Concerns\BuildsMatchTables;
use Tests\Feature\Progression\Concerns\WinsMatches;
use Tests\TestCase;

/**
 * Experiencia y nivel (CAP13-F01, OQ-014, GAP-026). Usan el Node real; el doble del motor solo fuerza un empate o una carrera.
 * Pendiente de integración: dos fines simultáneos del mismo jugador (SQLite no lo permite, GAP-016).
 */
class XpTest extends TestCase
{
    use BuildsMatchTables;
    use RefreshDatabase;
    use WinsMatches;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CardSeeder::class);
    }

    public function test_ca_p13_f01_a_c01_victoria_valida_da_xp(): void
    {
        $user = $this->player();

        $match = $this->win($user);

        $this->finish->assertJsonPath('xp', 45);
        $this->assertSame(45, $match->xp);
        $this->assertSame(45, $user->fresh()->xp);
    }

    public function test_ca_p13_f01_a_c01_xp_por_resultado_y_dificultad(): void
    {
        foreach (['easy' => 30, 'normal' => 45, 'hard' => 60] as $difficulty => $xp) {
            $user = $this->player();
            $match = $this->win($user, $difficulty);
            $this->finish->assertJsonPath('xp', $xp);
            $this->assertSame([$xp, $xp], [$match->xp, $user->fresh()->xp]);
        }

        // Derrota: 10 x 1,5 = 15. Empate: 15 x 1,5 = 22 (hacia abajo).
        $user = $this->player();
        $lost = $this->setUpTable($this->start($user), [], 1, [], [$this->unit(902, 'xokas', 9, 9)]);
        $state = $lost->state;
        $state['channels'][0]['viewers'] = 1;
        $lost->state = $state;
        $lost->save();
        $this->act($user, $lost, 1, ['type' => 'endTurn'])->assertOk()->assertJsonPath('over', 'lose')->assertJsonPath('xp', 15);
        $this->assertSame(15, $user->fresh()->xp);

        $this->assertSame(22, app(Progression::class)->xpFor('draw', 'normal'));
        $this->assertSame(10, app(Progression::class)->xpFor('lose', 'easy'));
    }

    public function test_ca_p13_f01_a_c01_los_valores_salen_de_la_configuracion(): void
    {
        config(['stramers.xp.base.win' => 7, 'stramers.xp.multiplier.normal' => 2]);
        $user = $this->player();

        $this->win($user);

        $this->finish->assertJsonPath('xp', 14);
        $this->assertSame(14, $user->fresh()->xp);
    }

    /** Doble de test: el motor declara empate (uno real exige que los dos canales caigan a la vez). */
    public function test_ca_p13_f01_a_c01_el_empate_da_xp(): void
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

        $this->act($user, $match, 1, ['type' => 'endTurn'])->assertOk()->assertJsonPath('over', 'draw')->assertJsonPath('xp', 22);

        $this->assertSame(22, $user->fresh()->xp);
    }

    public function test_ca_p13_f01_a_c01_un_solo_pago_por_partida_y_la_recarga_recuerda_la_xp(): void
    {
        $user = $this->player();
        $match = $this->win($user);

        $this->act($user, $match, 2, ['type' => 'attack', 'attacker' => 901, 'target' => 'face'])->assertOk()->assertJsonPath('xp', 45);
        $this->assertSame(45, $user->fresh()->xp);

        $this->actingAs($user)->get("/partidas/{$match->id}")->assertInertia(fn ($page) => $page->where('xp', 45));
    }

    public function test_ca_p13_f01_a_c01_la_xp_se_da_aunque_se_haya_llegado_al_tope_diario_de_monedas(): void
    {
        config(['stramers.rewards.daily_cap' => 1]);
        $user = $this->player();
        $this->win($user);

        $this->win($user);

        $this->finish->assertJsonPath('reward.dailyCapReached', true)->assertJsonPath('xp', 45);
        $this->assertSame(90, $user->fresh()->xp);
    }

    /** Doble de test: otra petición termina la partida mientras esta ejecuta el motor (GAP-016). */
    public function test_ca_p13_f01_a_c01_la_peticion_que_pierde_la_carrera_del_fin_no_da_xp(): void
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
                    'seq' => 5, 'status' => 'finished', 'result' => 'win', 'xp' => 45,
                    'last_response' => json_encode(['seq' => 5, 'ganadora' => true]),
                ]);

                return $result;
            }
        };
        $engine->matchId = $match->id;
        $this->app->instance(MatchEngine::class, $engine);

        $this->act($user, $match, 1, ['type' => 'attack', 'attacker' => 901, 'target' => 'face'])->assertStatus(409);

        $this->assertSame(0, $user->fresh()->xp);
    }

    public function test_ca_p13_f01_a_c02_nivel_desde_tabla_de_la_configuracion(): void
    {
        $progression = app(Progression::class);

        // Del nivel N al N+1 cuesta 100·N: umbrales 0, 100, 300, 600...
        foreach ([[0, 1], [99, 1], [100, 2], [299, 2], [300, 3], [599, 3], [600, 4]] as [$xp, $level]) {
            $this->assertSame($level, $progression->levelFor($xp), "xp {$xp}");
        }

        config(['stramers.xp.level_step' => 10]);
        $this->assertSame(2, $progression->levelFor(10));
    }

    public function test_ca_p13_f01_a_c02_el_nivel_maximo_no_desborda(): void
    {
        $progression = app(Progression::class);
        $top = 100 * (49 * 50 / 2); // xp que da el nivel 50

        $this->assertSame(49, $progression->levelFor($top - 1));
        $this->assertSame(50, $progression->levelFor($top));
        $this->assertSame(50, $progression->levelFor($top * 10));

        $progress = $progression->progressFor($top * 10);
        $this->assertSame([50, true], [$progress['level'], $progress['max']]);
        $this->assertSame($progress['needed'], $progress['into']);
        $this->assertSame(1.0, $progress['ratio']);
    }

    public function test_ca_p13_f01_a_c02_el_nivel_guardado_sigue_a_la_xp(): void
    {
        $user = $this->player();
        $user->forceFill(['xp' => 95])->save();

        $this->win($user, 'easy'); // +30 -> 125

        $fresh = $user->fresh();
        $this->assertSame([125, 2], [$fresh->xp, $fresh->level]);
    }

    public function test_ca_p13_f01_a_c02_nivel_desde_tabla_y_menu_muestra_barra(): void
    {
        $user = User::factory()->create();
        $user->forceFill(['xp' => 150])->save();

        $this->actingAs($user)->get('/menu')->assertOk()->assertInertia(fn ($page) => $page
            ->where('progress.level', 2)
            ->where('progress.into', 50)
            ->where('progress.needed', 200)
            ->where('progress.max', false)
            ->where('progress.ratio', 0.25));
    }

    public function test_ca_p13_f01_a_c02_un_jugador_nuevo_empieza_en_el_nivel_1(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/menu')->assertInertia(fn ($page) => $page->where('progress.level', 1)->where('progress.into', 0)->where('progress.needed', 100));
    }

    public function test_ca_p13_f01_a_c04_invalida_y_abandonada_no_dan_xp(): void
    {
        $user = $this->player();

        // Abandonada: caduca a las 24 h.
        $stale = $this->start($user);
        GameMatch::whereKey($stale->id)->update(['created_at' => now()->subHours(25)]);
        $this->assertSame(1, app(MatchLifecycle::class)->abandonStale($user));

        // Caducada sin marcar: la acción no la termina.
        $late = $this->setUpTable($this->start($user), [], 3, [$this->unit(901, 'xokas', 4, 4)], [], 3);
        GameMatch::whereKey($late->id)->update(['created_at' => now()->subHours(25)]);
        $this->act($user, $late, 1, ['type' => 'attack', 'attacker' => 901, 'target' => 'face'])->assertStatus(409);

        $this->assertSame(MatchStatus::Abandoned, $late->fresh()->status);
        $this->assertSame([0, 0, 0], [$stale->fresh()->xp, $late->fresh()->xp, $user->fresh()->xp]);
    }

    public function test_ca_p13_f01_a_c04_una_partida_heredada_de_v01_no_da_xp(): void
    {
        $user = $this->player();
        $legacy = GameMatch::forceCreate(['user_id' => $user->id, 'result' => 'win', 'turns' => 5, 'seed' => 1, 'status' => 'finished']);

        $this->assertSame(0, GameMatch::valid()->where('user_id', $user->id)->count());
        $this->act($user, $legacy, 1, ['type' => 'endTurn'])->assertStatus(409); // ya terminada: no se juega ni se paga
        $this->assertSame([0, 0], [$legacy->fresh()->xp, $user->fresh()->xp]);
    }

    public function test_ca_p13_f01_a_c01_el_cliente_no_decide_la_xp(): void
    {
        $user = $this->player();
        $match = $this->setUpTable($this->start($user), [], 3, [$this->unit(901, 'xokas', 4, 4)], [], 3);

        $this->actingAs($user)->postJson("/partidas/{$match->id}/acciones", [
            'seq' => 1, 'action' => ['type' => 'attack', 'attacker' => 901, 'target' => 'face'], 'xp' => 9999,
        ])->assertOk()->assertJsonPath('xp', 45); // la `xp` enviada se ignora

        $this->assertSame(45, $user->fresh()->xp);
    }
}
