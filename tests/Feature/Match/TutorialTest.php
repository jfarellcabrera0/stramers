<?php

namespace Tests\Feature\Match;

use App\Actions\Jetstream\DeleteUser;
use App\Enums\MatchMode;
use App\Enums\MatchStatus;
use App\Models\CoinTransaction;
use App\Models\GameMatch;
use App\Models\User;
use Database\Seeders\CardSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Tests\Feature\Match\Concerns\BuildsMatchTables;
use Tests\TestCase;

/**
 * Tracer del tutorial (v0.4/07, CAP22-F01-AC02, AC07): partida `mode=tutorial` con mazos y semilla fijos, y el servidor solo acepta la
 * acción del paso actual. Ejecuta el Node real: sin dobles de test. Ofrecer, saltar y repetir son de v0.4/08 (TutorialOfferTest);
 * queda pendiente de integración la recompensa (v0.4/09).
 */
class TutorialTest extends TestCase
{
    use BuildsMatchTables;
    use RefreshDatabase;

    /** Las acciones de los pasos de `resources/js/Game/tutorial/steps.js`, en orden. */
    private const PLAY_STEPS = [
        ['type' => 'play', 'handIndex' => 2, 'targets' => []],
        ['type' => 'endTurn'],
        ['type' => 'play', 'handIndex' => 3, 'targets' => [52]],
        ['type' => 'attack', 'attacker' => 50, 'target' => 'face'],
        ['type' => 'endTurn'],
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CardSeeder::class);
    }

    private function startTutorial(User $user): GameMatch
    {
        $this->actingAs($user)->post('/tutorial')->assertRedirect();

        return GameMatch::where('user_id', $user->id)->latest('id')->firstOrFail();
    }

    /** @param  array<string, mixed>  $action */
    private function act(User $user, GameMatch $match, int $seq, array $action): TestResponse
    {
        return $this->actingAs($user)->postJson("/partidas/{$match->id}/acciones", ['seq' => $seq, 'action' => $action]);
    }

    /** Juega los cinco pasos y devuelve la partida terminada. */
    private function playAllSteps(User $user, GameMatch $match): GameMatch
    {
        foreach (self::PLAY_STEPS as $i => $action) {
            $this->act($user, $match, $i + 1, $action)->assertOk();
        }

        return $match->fresh();
    }

    public function test_ca_p22_f01_a_c02_en_el_tutorial_solo_se_acepta_la_accion_del_paso(): void
    {
        $user = $this->player();
        $match = $this->startTutorial($user);

        $this->assertSame(MatchMode::Tutorial, $match->mode);
        // Paso 1: jugar a Streamer. Cualquier otra acción, aunque sea legal en el motor, se rechaza y no cambia nada.
        $this->act($user, $match, 1, ['type' => 'endTurn'])->assertStatus(422);
        $this->act($user, $match, 1, ['type' => 'play', 'handIndex' => 0, 'targets' => []])->assertStatus(422);
        $this->assertSame(0, $match->fresh()->seq);

        $ok = $this->act($user, $match, 1, self::PLAY_STEPS[0])->assertOk();
        $this->assertSame(1, $ok->json('tutorial.step'));
        // Paso 2 (pasar turno): la acción del paso anterior ya no vale.
        $this->act($user, $match, 2, self::PLAY_STEPS[0])->assertStatus(422);
        $this->assertSame(1, $match->fresh()->seq);
    }

    public function test_ca_p22_f01_a_c02_el_motor_rechaza_la_accion_fuera_de_paso_aunque_el_servidor_la_ofreciera(): void
    {
        // Segunda barrera: con `legalActions` guardadas manipuladas (todas las del motor), el motor sigue sin aceptar lo que no es del paso.
        $user = $this->player();
        $match = $this->startTutorial($user);
        $last = $match->last_response;
        $last['legalActions'][] = ['type' => 'endTurn'];
        $match->last_response = $last;
        $match->save();

        $this->assertContains(['type' => 'endTurn'], $match->fresh()->last_response['legalActions']);
        $this->act($user, $match, 1, ['type' => 'endTurn'])->assertStatus(422);
        $this->assertSame(0, $match->fresh()->seq);
    }

    public function test_ca_p22_f01_a_c02_partida_con_semilla_y_mazos_fijos_y_solo_la_accion_del_paso(): void
    {
        [$a, $b] = [$this->player(), $this->player()];
        $one = $this->startTutorial($a);
        $two = $this->startTutorial($b);

        // Mismas manos, mismos mazos y mismo azar para todos; la semilla fija no sale de la vista.
        $this->assertSame($one->last_response['view'], $two->last_response['view']);
        $this->assertSame('streamer', $one->last_response['view']['channels'][0]['hand'][2]['id']);
        // El azar del motor es el mismo (semilla fija); la columna `seed` es propia de cada partida y distinta (GAP-079).
        $this->assertSame($one->state['seed'], $two->state['seed']);
        $this->assertSame($one->state['rng'], $two->state['rng']);
        $this->assertNotSame($one->seed, $two->seed);
        $this->assertNotSame(config('stramers.tutorial.seed'), $one->seed);
        $this->assertSame('normal', $one->difficulty);
        $this->assertNull($one->deck_id);
        $this->assertSame([self::PLAY_STEPS[0]], array_values(array_filter($one->last_response['legalActions'], fn ($x) => $x['type'] === 'play' && $x['handIndex'] === 2)));
        $this->assertCount(1, $one->last_response['legalActions'], 'El navegador solo recibe la acción del paso.');
        $this->assertArrayNotHasKey('hand', $one->last_response['view']['channels'][1], 'La mano de la IA no sale.');
        $this->assertSame(0, $one->state['firstChannel']);
    }

    public function test_la_configuracion_del_tutorial_es_la_que_prueba_vitest(): void
    {
        // Vitest no lee PHP: su partida fija vive en este JSON. Si cambia la config sin él (o al revés), los pasos podrían no valer.
        $fixture = json_decode(file_get_contents(resource_path('js/Game/tutorial/__tests__/fixture.json')), true);

        $this->assertSame($fixture, config('stramers.tutorial'));
    }

    public function test_semilla_del_tutorial_empieza_el_jugador(): void
    {
        $match = $this->startTutorial($this->player());

        $this->assertSame(0, $match->state['firstChannel']);
        $this->assertSame(0, $match->last_response['view']['cur']);
        $this->assertArrayNotHasKey('steps', array_filter($match->last_response, fn ($v) => $v !== []), 'La IA no juega al empezar (GAP-066).');
    }

    public function test_la_partida_fija_llega_al_final_con_los_pasos(): void
    {
        $user = $this->player();
        $match = $this->startTutorial($user);

        $done = $this->playAllSteps($user, $match);

        $this->assertSame(MatchStatus::Finished, $done->status);
        $this->assertTrue($done->last_response['tutorial']['done']);
        $this->assertSame([], $done->last_response['legalActions']);
        $this->act($user, $match, 6, ['type' => 'endTurn'])->assertStatus(409);
    }

    public function test_ca_p22_f01_a_c07_el_tutorial_no_cuenta_ni_da_xp_monedas_ni_logros_de_partida(): void
    {
        $user = $this->player();
        $match = $this->startTutorial($user);

        $done = $this->playAllSteps($user, $match);

        // CAP22-F01-AC07: la partida no da XP, monedas ni logros de partida. El sobre gratis (v0.4/09, CAP22-F01-AC04) sí mueve monedas
        // (repetidas, `tutorial_reward`) y desbloquea los logros de sobres y de colección (`TutorialPackTest`): aquí solo se excluye lo de la partida.
        $user->refresh();
        $this->assertSame(0, $user->xp);
        $this->assertSame(0, $done->xp);
        $this->assertSame(0, $done->reward_coins);
        $reasons = CoinTransaction::where('user_id', $user->id)->pluck('reason')->map(fn ($r) => $r->value)->unique()->all();
        $this->assertEmpty(array_intersect($reasons, ['match_reward', 'level_up']));
        $this->assertEmpty(array_diff($reasons, ['tutorial_reward', 'achievement']));
        $slugs = DB::table('achievement_user')->where('user_id', $user->id)->pluck('achievement_slug')->all();
        $this->assertEmpty(array_diff($slugs, ['primer_sobre', 'mitad_catalogo']), 'Solo logros de sobres y de colección.');
        $this->assertArrayNotHasKey('reward', $done->last_response);
        $this->assertArrayNotHasKey('achievements', $done->last_response);
        // Ni en victorias y derrotas, ni en el historial, ni en lo que cuenta como partida válida.
        $this->assertSame(0, GameMatch::valid()->count());
        $this->actingAs($user)->get('/menu')->assertInertia(fn ($page) => $page->where('record.wins', 0)->where('record.losses', 0));
    }

    public function test_ca_p22_f01_a_c07_un_tutorial_que_el_motor_da_por_ganado_tampoco_da_recompensas(): void
    {
        // Aunque el motor diera un resultado (`over`), el modo tutorial no pasa por `Progression` ni por los logros de partida.
        $user = $this->player();
        $match = $this->startTutorial($user);
        foreach (array_slice(self::PLAY_STEPS, 0, 3) as $i => $action) {
            $this->act($user, $match, $i + 1, $action)->assertOk();
        }
        $match->refresh();
        $state = $match->state;
        $state['channels'][1]['viewers'] = 1; // el ataque del paso 4 remata
        $match->state = $state;
        $match->save();
        $coins = $user->fresh()->coins;

        $this->act($user, $match, 4, self::PLAY_STEPS[3])->assertOk();

        $match->refresh();
        $this->assertSame(MatchStatus::Finished, $match->status);
        $this->assertSame($coins, $user->fresh()->coins);
        $this->assertSame(0, $user->fresh()->xp);
        $this->assertSame(0, DB::table('achievement_user')->where('user_id', $user->id)->count());
        $this->assertSame(0, CoinTransaction::where('user_id', $user->id)->count());
        $this->assertArrayNotHasKey('reward', $match->last_response);
        $this->assertSame(0, GameMatch::valid()->count());
    }

    public function test_el_tutorial_no_entra_en_valid_ni_en_el_historial(): void
    {
        $user = $this->player();
        $match = $this->startTutorial($user);
        $this->playAllSteps($user, $match);
        GameMatch::whereKey($match->id)->update(['result' => 'win']);

        $this->assertSame(0, GameMatch::valid()->count());
        $this->assertSame(0, $user->matches()->valid()->count());
    }

    public function test_dos_peticiones_a_la_vez_no_aplican_el_mismo_paso_dos_veces(): void
    {
        // Concurrencia por `seq`: reenviar la acción del paso 1 devuelve la misma respuesta sin avanzar otro paso.
        $user = $this->player();
        $match = $this->startTutorial($user);

        $first = $this->act($user, $match, 1, self::PLAY_STEPS[0])->assertOk();
        $again = $this->act($user, $match, 1, self::PLAY_STEPS[0])->assertOk();

        $this->assertSame($first->json('tutorial'), $again->json('tutorial'));
        $this->assertSame(1, $match->fresh()->state['tutorialStep']);
        $this->assertSame(1, $match->fresh()->seq);
    }

    public function test_el_tutorial_no_expone_semilla_ni_estado_ni_la_mano_de_la_ia(): void
    {
        $user = $this->player();
        $match = $this->startTutorial($user);

        $this->actingAs($user)->get("/partidas/{$match->id}")->assertOk()->assertInertia(function ($page) {
            $props = $page->toArray()['props'];
            $this->assertSame(['step' => 0, 'total' => 5, 'done' => false], $props['tutorial']);
            $json = json_encode($props);
            $this->assertStringNotContainsString(config('stramers.tutorial.seed'), $json);
            $this->assertArrayNotHasKey('hand', $props['view']['channels'][1]);
        });
    }

    public function test_el_tutorial_es_del_jugador_y_no_de_otro(): void
    {
        $user = $this->player();
        $match = $this->startTutorial($user);

        $this->actingAs($this->player())->get("/partidas/{$match->id}")->assertNotFound();
        $this->act($this->player(), $match, 1, self::PLAY_STEPS[0])->assertNotFound();
    }

    public function test_con_una_partida_en_curso_el_tutorial_la_retoma(): void
    {
        $user = $this->player();
        $current = $this->start($user);

        $this->actingAs($user)->post('/tutorial')->assertRedirect(route('match.show', $current));
        $this->assertSame(1, GameMatch::where('user_id', $user->id)->count());
    }

    public function test_borrar_la_cuenta_borra_sus_partidas_de_tutorial(): void
    {
        $user = $this->player();
        $this->startTutorial($user);

        app(DeleteUser::class)->delete($user);

        $this->assertSame(0, GameMatch::count());
    }
}
