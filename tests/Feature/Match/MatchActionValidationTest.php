<?php

namespace Tests\Feature\Match;

use App\Models\GameMatch;
use App\Services\MatchEngine;
use Database\Seeders\CardSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Feature\Match\Concerns\BuildsMatchTables;
use Tests\TestCase;

/**
 * CAP11-F01-AC08: forma de la acción, acciones ilegales y dueño de la partida. Todo corre con el Node real salvo
 * donde se indica un doble del motor (que falla si se le llama: la validación y la primera barrera no arrancan Node).
 */
class MatchActionValidationTest extends TestCase
{
    use BuildsMatchTables;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CardSeeder::class);
        RateLimiter::clear('match');
    }

    /** @return array<string, mixed> mesa con Horcus (pide objetivo), Jagger (10 bits) y un creador dormido */
    private function table(): array
    {
        $match = $this->start($user = $this->player());
        $match = $this->setUpTable($match, ['horcus', 'jagger', 'xokas'], 4, [$this->unit(901, 'espectador', 1, 1), $this->unit(903, 'xokas', 4, 4, false)], [$this->unit(902, 'roedor', 1, 1)]);

        return [$user, $match];
    }

    /** @return array<string, array<int, mixed>> caso => [acción ilegal] */
    public static function illegalActions(): array
    {
        return [
            'sin bits suficientes' => [['type' => 'play', 'handIndex' => 1, 'targets' => []]],
            'carta que no existe en la mano' => [['type' => 'play', 'handIndex' => 9, 'targets' => []]],
            'falta el objetivo obligatorio' => [['type' => 'play', 'handIndex' => 0, 'targets' => []]],
            'objetivo que no existe' => [['type' => 'play', 'handIndex' => 0, 'targets' => [555]]],
            'objetivo propio en una carta contra el rival' => [['type' => 'play', 'handIndex' => 0, 'targets' => [901]]],
            'objetivos de más' => [['type' => 'play', 'handIndex' => 0, 'targets' => [902, 'face']]],
            'atacar con un creador dormido' => [['type' => 'attack', 'attacker' => 903, 'target' => 'face']],
            'atacar con quien no existe' => [['type' => 'attack', 'attacker' => 555, 'target' => 'face']],
            'atacar con un creador del rival' => [['type' => 'attack', 'attacker' => 902, 'target' => 'face']],
            'atacar a un objetivo que no existe' => [['type' => 'attack', 'attacker' => 901, 'target' => 555]],
            'atacar a un creador propio' => [['type' => 'attack', 'attacker' => 901, 'target' => 903]],
        ];
    }

    /** @param array<string, mixed> $action */
    #[DataProvider('illegalActions')]
    public function test_ca_p11_f01_a_c08_accion_ilegal_422_sin_cambios(array $action): void
    {
        [$user, $match] = $this->table();
        $antes = [$match->seq, $match->state, $match->last_response];

        $this->act($user, $match, 1, $action)
            ->assertStatus(422)
            ->assertJsonPath('error', 'illegal_action')
            ->assertJsonStructure(['message', 'errors' => ['action']]);

        $fresh = $match->fresh();
        $this->assertSame($antes, [$fresh->seq, $fresh->state, $fresh->last_response]);
        // Una acción legal sí se aplica: lo anterior no era un bloqueo general.
        $this->act($user, $match, 1, ['type' => 'play', 'handIndex' => 0, 'targets' => [902]])->assertOk();
    }

    public function test_ca_p11_f01_a_c08_una_accion_fuera_de_legal_actions_se_rechaza_sin_arrancar_el_motor(): void
    {
        [$user, $match] = $this->table();
        $engine = new class extends MatchEngine
        {
            public int $calls = 0;

            public function act(array $snapshot, array $state, array $action, string $difficulty): array
            {
                $this->calls++;

                return parent::act($snapshot, $state, $action, $difficulty);
            }
        };
        $this->app->instance(MatchEngine::class, $engine);

        foreach (self::illegalActions() as [$action]) {
            $this->act($user, $match, 1, $action)->assertStatus(422)->assertJsonPath('error', 'illegal_action');
        }
        $this->assertSame(0, $engine->calls);

        $this->act($user, $match, 1, ['type' => 'endTurn'])->assertOk(); // lo legal sí llega al motor
        $this->assertSame(1, $engine->calls);
    }

    public function test_ca_p11_f01_a_c08_el_motor_repite_la_comprobacion_de_legalidad_como_segunda_barrera(): void
    {
        [, $match] = $this->table();
        $engine = new MatchEngine;

        // Horcus pide un objetivo: con dos, el motor lo habría ignorado; cli.js lo rechaza porque no es una acción legal.
        $this->assertSame(['error' => 'illegal_action'], $engine->act($match->catalog_snapshot, $match->state, ['type' => 'play', 'handIndex' => 0, 'targets' => [902, 'face']], 'normal'));
        $this->assertArrayNotHasKey('error', $engine->act($match->catalog_snapshot, $match->state, ['type' => 'play', 'handIndex' => 0, 'targets' => [902]], 'normal'));
    }

    /** @return array<string, array{0: mixed, 1: string}> caso => [acción, clave con el error de validación] */
    public static function malformedActions(): array
    {
        return [
            'tipo desconocido' => [['type' => 'volar'], 'action.type'],
            'sin tipo' => [['handIndex' => 0], 'action.type'],
            'endTurn con clave extra' => [['type' => 'endTurn', 'extra' => 'x'], 'action'],
            'handIndex como texto' => [['type' => 'play', 'handIndex' => '0', 'targets' => []], 'action.handIndex'],
            'handIndex negativo' => [['type' => 'play', 'handIndex' => -1, 'targets' => []], 'action.handIndex'],
            'sin targets' => [['type' => 'play', 'handIndex' => 0], 'action.targets'],
            'targets no es lista' => [['type' => 'play', 'handIndex' => 0, 'targets' => 'face'], 'action.targets'],
            'tres objetivos' => [['type' => 'play', 'handIndex' => 0, 'targets' => [1, 2, 3]], 'action.targets'],
            'objetivo con tipo raro' => [['type' => 'play', 'handIndex' => 0, 'targets' => [['x' => 1]]], 'action.targets.0'],
            'objetivo texto distinto de face' => [['type' => 'play', 'handIndex' => 0, 'targets' => ['cara']], 'action.targets.0'],
            'jugar con clave extra' => [['type' => 'play', 'handIndex' => 0, 'targets' => [], 'free' => true], 'action'],
            'ataque sin atacante' => [['type' => 'attack', 'target' => 'face'], 'action.attacker'],
            'ataque sin objetivo' => [['type' => 'attack', 'attacker' => 1], 'action.target'],
            'ataque con clave extra' => [['type' => 'attack', 'attacker' => 1, 'target' => 'face', 'damage' => 99], 'action'],
            'acción como texto' => ['endTurn', 'action'],
        ];
    }

    /** La respuesta es un error de validación del FormRequest (sin `error`, que es el del servicio) y el motor ni se toca. */
    #[DataProvider('malformedActions')]
    public function test_ca_p11_f01_a_c08_la_forma_de_la_accion_se_valida(mixed $action, string $key): void
    {
        $match = $this->start($user = $this->player());
        $antes = $match->state;

        $this->actingAs($user)->postJson("/partidas/{$match->id}/acciones", ['seq' => 1, 'action' => $action])
            ->assertStatus(422)->assertJsonValidationErrors($key)->assertJsonMissingPath('error');

        $this->assertSame($antes, $match->fresh()->state);
    }

    public function test_ca_p11_f01_a_c08_sin_seq_o_con_seq_invalido_es_error_de_validacion(): void
    {
        $match = $this->start($user = $this->player());

        $this->actingAs($user)->postJson("/partidas/{$match->id}/acciones", ['action' => ['type' => 'endTurn']])
            ->assertStatus(422)->assertJsonValidationErrors('seq')->assertJsonMissingPath('error');
        $this->actingAs($user)->postJson("/partidas/{$match->id}/acciones", ['seq' => 0, 'action' => ['type' => 'endTurn']])
            ->assertStatus(422)->assertJsonValidationErrors('seq');
    }

    public function test_ca_p11_f01_a_c08_la_peticion_se_limita_a_4_kb(): void
    {
        $match = $this->start($user = $this->player());

        // Una acción por lo demás válida, con la petición pasada de 4 KB (OT-007).
        $this->actingAs($user)->postJson("/partidas/{$match->id}/acciones", ['seq' => 1, 'action' => ['type' => 'endTurn'], 'relleno' => str_repeat('x', 5000)])
            ->assertStatus(422)->assertJsonValidationErrors('action')->assertJsonMissingPath('error');
        $this->actingAs($user)->postJson("/partidas/{$match->id}/acciones", ['seq' => 1, 'action' => ['type' => 'endTurn']])->assertOk();
    }

    public function test_ca_p11_f01_a_c08_solo_el_dueño_actua_y_el_resto_recibe_404_incluso_con_cuerpo_mal_formado(): void
    {
        $match = $this->start($this->player());
        $otro = $this->player();
        $antes = GameMatch::find($match->id)->state;

        foreach ([['seq' => 1, 'action' => ['type' => 'endTurn']], ['seq' => 'x', 'action' => 'volar'], []] as $body) {
            $this->actingAs($otro)->postJson("/partidas/{$match->id}/acciones", $body)->assertNotFound();
        }
        // Una partida que no existe responde igual: no se revela qué ids existen.
        $this->actingAs($otro)->postJson('/partidas/999999/acciones', ['seq' => 'x'])->assertNotFound();
        $this->assertSame($antes, $match->fresh()->state);
    }
}
