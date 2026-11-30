<?php

namespace Tests\Feature\Match;

use App\Enums\MatchStatus;
use App\Exceptions\MatchEngineFailed;
use App\Models\GameMatch;
use App\Models\User;
use App\Services\MatchEngine;
use App\Services\SeedGenerator;
use App\Services\StarterKit;
use Database\Seeders\CardSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Información oculta en los eventos, concurrencia, fallos del motor, límites y semillas de la partida del servidor.
 * Usan el Node real salvo donde se indica un doble de test (pendiente de integración: la carrera real entre dos
 * peticiones paralelas, que SQLite no permite reproducir).
 */
class ServerMatchRobustnessTest extends TestCase
{
    use RefreshDatabase;

    private const ENDTURN = ['action' => ['type' => 'endTurn']];

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CardSeeder::class);
    }

    private function player(): User
    {
        $user = User::factory()->create();
        app(StarterKit::class)->grant($user);

        return $user->fresh();
    }

    private function start(User $user): GameMatch
    {
        $this->actingAs($user)->post('/partidas')->assertRedirect();

        return GameMatch::where('user_id', $user->id)->latest('id')->firstOrFail();
    }

    /** @param array<int, string> $seeds */
    private function fixedSeeds(array $seeds): void
    {
        $this->app->instance(SeedGenerator::class, new class($seeds) extends SeedGenerator
        {
            public function __construct(private array $seeds) {}

            public function next(): string
            {
                return array_shift($this->seeds);
            }
        });
    }

    public function test_ca_p11_f01_a_c07_lo_que_gana_la_ia_con_millor_no_llega_al_navegador(): void
    {
        $this->fixedSeeds([str_repeat('1', 32)]);
        $match = $this->start($user = $this->player());
        // La IA tiene solo a Millor en la mano y bits de sobra: lo jugará en su turno.
        $state = $match->state;
        $state['channels'][1]['hand'] = [['cid' => 900, 'id' => 'millor']];
        $state['channels'][1]['board'] = [];
        $state['channels'][1]['maxBits'] = 9;
        $match->state = $state;
        $match->save();

        $response = $this->actingAs($user)->postJson("/partidas/{$match->id}/acciones", ['seq' => 1, ...self::ENDTURN])->assertOk();
        $retry = $this->actingAs($user)->postJson("/partidas/{$match->id}/acciones", ['seq' => 1, ...self::ENDTURN])->assertOk(); // AC11: misma respuesta

        $effect = collect($response->json('steps'))->flatMap(fn ($step) => $step['events'])->first(fn ($e) => $e['type'] === 'effect' && $e['card'] === 'millor');
        $this->assertNotNull($effect, 'La IA ha jugado Millor.');
        $this->assertNull($effect['gained']);
        foreach ([$response->getContent(), json_encode($match->fresh()->last_response), $retry->getContent()] as $json) {
            $this->assertStringNotContainsString('"gained":"', $json);
        }
    }

    public function test_ca_p11_f01_a_c09_enviar_dos_veces_la_misma_accion_aplica_solo_la_primera(): void
    {
        $match = $this->start($user = $this->player());

        $this->actingAs($user)->postJson("/partidas/{$match->id}/acciones", ['seq' => 1, ...self::ENDTURN])->assertOk();
        $estado = $match->fresh()->state;
        $this->actingAs($user)->postJson("/partidas/{$match->id}/acciones", ['seq' => 1, ...self::ENDTURN])->assertOk()->assertJsonPath('seq', 1); // AC11: no se aplica otra vez

        $this->assertSame([1, $estado], [$match->fresh()->seq, $match->fresh()->state]);
    }

    /** Doble de test: otra petición guarda su acción mientras esta ejecuta el motor. La carrera real queda pendiente de integración. */
    public function test_ca_p11_f01_a_c09_si_otra_peticion_guarda_mientras_corre_el_motor_responde_409_y_no_pisa_nada(): void
    {
        $match = $this->start($user = $this->player());
        $id = $match->id;
        $this->app->instance(MatchEngine::class, new class extends MatchEngine
        {
            public int $matchId = 0;

            public function act(array $snapshot, array $state, array $action, string $difficulty): array
            {
                $result = parent::act($snapshot, $state, $action, $difficulty);
                GameMatch::whereKey($this->matchId)->update(['seq' => 2, 'last_response' => json_encode(['seq' => 2, 'ganadora' => true])]);

                return $result;
            }
        });
        $this->app->make(MatchEngine::class)->matchId = $id;
        $antes = $match->state;

        $this->actingAs($user)->postJson("/partidas/{$id}/acciones", ['seq' => 1, ...self::ENDTURN])
            ->assertStatus(409)->assertJsonPath('ganadora', true); // otra acción (seq 2) ganó la carrera; el mismo seq se prueba en MatchActionsTest

        $this->assertSame($antes, $match->fresh()->state, 'La petición que llega tarde no guarda su estado.');
    }

    public function test_ca_p11_f01_a_c09_si_el_motor_falla_responde_503_y_la_partida_no_cambia(): void
    {
        $match = $this->start($user = $this->player());
        $antes = $match->state;
        config(['stramers.engine.node' => '/no/existe/node']);

        $this->actingAs($user)->postJson("/partidas/{$match->id}/acciones", ['seq' => 1, ...self::ENDTURN])
            ->assertStatus(503)->assertJsonPath('error', 'engine_unavailable');

        $this->assertSame([0, $antes], [$match->fresh()->seq, $match->fresh()->state]);
    }

    public function test_ca_p11_f01_a_c01_si_el_motor_falla_al_jugar_no_se_crea_la_partida(): void
    {
        config(['stramers.engine.node' => '/no/existe/node']);

        $this->actingAs($this->player())->post('/partidas')->assertRedirect('/menu')->assertSessionHas('warning');

        $this->assertSame(0, GameMatch::count());
    }

    /** Escribe un script de Node de prueba que responde `$json` (expresión JS) y lo apunta en la configuración. */
    private function scriptReplying(string $json): string
    {
        $file = sys_get_temp_dir().'/stramers-engine-'.uniqid().'.cjs';
        file_put_contents($file, 'process.stdin.resume().on("end",()=>process.stdout.write('.$json.'));');
        config(['stramers.engine.script' => $file]);

        return $file;
    }

    public function test_ca_p11_f01_a_c07_el_motor_corre_con_entorno_minimo(): void
    {
        $script = $this->scriptReplying('JSON.stringify({state:{},events:[],view:{},legalActions:[],over:null,env:Object.keys(process.env)})');
        // Process hereda getenv() cruzado con $_SERVER y $_ENV: la variable de prueba se pone en los tres sitios.
        putenv('STRAMERS_SECRETO_PRUEBA=1');
        $_ENV['STRAMERS_SECRETO_PRUEBA'] = $_SERVER['STRAMERS_SECRETO_PRUEBA'] = '1';

        try {
            $env = (new MatchEngine)->create([], [], 'normal', 1)['env'];
        } finally {
            putenv('STRAMERS_SECRETO_PRUEBA');
            unset($_ENV['STRAMERS_SECRETO_PRUEBA'], $_SERVER['STRAMERS_SECRETO_PRUEBA']);
            unlink($script);
        }

        $this->assertContains('PATH', $env);
        $this->assertNotContains('STRAMERS_SECRETO_PRUEBA', $env);
        $this->assertNotContains('APP_KEY', $env);
    }

    public function test_ca_p11_f01_a_c09_una_salida_incompleta_del_motor_lanza_motor_failed(): void
    {
        $script = $this->scriptReplying('JSON.stringify({state:{}})');

        try {
            $this->expectException(MatchEngineFailed::class);
            (new MatchEngine)->create([], [], 'normal', 1);
        } finally {
            unlink($script);
        }
    }

    public function test_ca_p11_f01_a_c01_si_create_devuelve_error_no_hay_partida_y_se_avisa(): void
    {
        $script = $this->scriptReplying('JSON.stringify({error:"boom"})');

        try {
            $this->actingAs($this->player())->post('/partidas')->assertRedirect('/menu')->assertSessionHas('warning');
            $this->assertSame(0, GameMatch::count());
            $this->expectException(MatchEngineFailed::class);
            (new MatchEngine)->create([], [], 'normal', 1);
        } finally {
            unlink($script);
        }
    }

    public function test_ca_p11_f01_a_c09_una_partida_de_v0_1_no_se_puede_retomar_ni_jugar(): void
    {
        $user = $this->player();
        $match = new GameMatch;
        $match->user_id = $user->id;
        $match->status = MatchStatus::Finished;
        $match->result = 'win';
        $match->turns = 10;
        $match->seed = 5;
        $match->save();

        $this->actingAs($user)->get("/partidas/{$match->id}")->assertNotFound();
        $this->actingAs($user)->postJson("/partidas/{$match->id}/acciones", ['seq' => 1, ...self::ENDTURN])
            ->assertStatus(409)->assertJsonPath('error', 'match_not_active');
    }

    public function test_ca_p11_f01_a_c01_el_servidor_elige_una_semilla_distinta_en_cada_partida(): void
    {
        $user = $this->player();
        foreach (range(1, 5) as $i) {
            GameMatch::where('user_id', $user->id)->update(['status' => 'abandoned']); // OT-007: una sola partida en curso por jugador
            $this->start($user);
        }

        $this->assertGreaterThan(1, GameMatch::pluck('seed')->unique()->count());
    }

    public function test_ca_p11_f01_a_c01_la_semilla_se_puede_fijar_y_una_colision_reintenta_con_otra(): void
    {
        $user = $this->player();
        $this->fixedSeeds([str_repeat('a', 32), str_repeat('a', 32), str_repeat('b', 32)]);

        $this->start($user);
        GameMatch::where('user_id', $user->id)->update(['status' => 'abandoned']); // OT-007: una sola partida en curso por jugador
        $this->start($user); // la primera ya existe para este jugador: usa la segunda sin dar error

        $this->assertSame([str_repeat('a', 32), str_repeat('b', 32)], GameMatch::orderBy('id')->pluck('seed')->all());
    }

    public function test_ca_p11_f01_a_c14_los_128_bits_de_la_semilla_llegan_al_azar_de_la_partida(): void
    {
        $base = 'f0e1d2c3b4a5968778695a4b3c2d1e0f';
        $lowOnly = substr($base, 0, 24).'3c2d1e0e'; // solo cambian los bits bajos
        $highOnly = 'f0e1d2c2'.substr($base, 8); // solo cambian los bits altos
        $this->fixedSeeds([$base, $lowOnly, $highOnly]);
        $user = $this->player();

        $rng = [];
        foreach (range(1, 3) as $i) {
            GameMatch::where('user_id', $user->id)->update(['status' => 'abandoned']); // OT-007: una sola partida en curso por jugador
            $rng[] = json_encode($this->start($user)->state['rng']);
        }

        $this->assertCount(3, array_unique($rng), 'Semillas que solo difieren en los bits bajos o en los altos dan el mismo azar.');
    }

    public function test_ca_p11_f01_a_c01_el_endpoint_de_jugar_limita_a_30_por_minuto(): void
    {
        $user = $this->player();

        foreach (range(1, 30) as $i) {
            GameMatch::where('user_id', $user->id)->update(['status' => 'abandoned']); // OT-007: una sola partida en curso por jugador
            $this->actingAs($user)->post('/partidas')->assertRedirect();
        }

        $this->actingAs($user)->post('/partidas')->assertStatus(429);
        $this->assertSame(30, GameMatch::count());
    }

    public function test_ca_p11_f01_a_c09_las_acciones_tienen_su_propio_limite_de_120_por_minuto(): void
    {
        $match = $this->start($user = $this->player());

        foreach (range(1, 120) as $i) {
            $this->actingAs($user)->postJson("/partidas/{$match->id}/acciones", ['seq' => 99, ...self::ENDTURN])->assertStatus(409);
        }

        $this->actingAs($user)->postJson("/partidas/{$match->id}/acciones", ['seq' => 99, ...self::ENDTURN])->assertStatus(429);
        // Las acciones no gastan el cupo de «Jugar».
        $this->actingAs($user)->post('/partidas')->assertRedirect();
    }
}
