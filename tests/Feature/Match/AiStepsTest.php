<?php

namespace Tests\Feature\Match;

use App\Models\GameMatch;
use App\Services\MatchResponse;
use Database\Seeders\CardSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Match\Concerns\BuildsMatchTables;
use Tests\TestCase;

/**
 * El turno de la IA llega acción a acción (CAP11-F01-AC15, GAP-013, GAP-017). Ejecuta el Node real: sin dobles de test.
 */
class AiStepsTest extends TestCase
{
    use BuildsMatchTables;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CardSeeder::class);
    }

    /** @return array<string, mixed> respuesta a «Pasar turno» con la IA con dos creadores listos para atacar */
    private function passTurn(?GameMatch &$match = null): array
    {
        $user = $this->player();
        $match = $this->setUpTable($this->start($user), [], 3, [], [$this->unit(2000, 'streamer', 2, 3), $this->unit(2001, 'streamer', 1, 3)]);

        return $this->act($user, $match, 1, ['type' => 'endTurn'])->assertOk()->json();
    }

    public function test_ca_p11_f01_a_c15_pasar_turno_trae_un_step_por_accion_de_la_ia(): void
    {
        $body = $this->passTurn();

        $aiEvents = collect($body['steps'])->flatMap(fn ($step) => $step['events']);
        $actions = $aiEvents->where('channel', 1)->whereIn('type', ['play', 'attack'])->count() + 1; // + pasar turno
        $this->assertGreaterThanOrEqual(3, $actions, 'Dos ataques y el fin de turno como mínimo.');
        $this->assertCount($actions, $body['steps']);
        foreach ($body['steps'] as $step) {
            $this->assertNotEmpty($step['events']);
        }
        $last = end($body['steps'])['view'];
        $this->assertSame(array_diff_key($last, ['cards' => 1]), array_diff_key($body['view'], ['cards' => 1]), 'El estado visible final de la raíz es el del último paso.');
        foreach ($body['steps'] as $step) { // la raíz define también las cartas citadas por los pasos (vía de más de 64 KB, sin `view` en ellos)
            $this->assertSame([], array_diff_key($step['view']['cards'], $body['view']['cards']));
        }
        $this->assertSame(1, $body['steps'][0]['view']['cur'], 'Mientras juega la IA el turno es suyo.');
        $this->assertSame(0, $body['view']['cur']);
        $this->assertNotContains('attack', collect($body['events'])->where('channel', 1)->pluck('type')->all(), 'La raíz solo trae la acción del jugador.');
    }

    public function test_ca_p11_f01_a_c15_pasar_turno_trae_un_step_por_accion_de_la_ia_sin_informacion_oculta(): void
    {
        $body = $this->passTurn($match);
        $aiHand = collect($match->fresh()->state['channels'][1]['hand'])->pluck('id');

        $this->assertNotEmpty($body['steps']);
        foreach (collect($body['events'])->where('channel', 1)->whereIn('type', ['draw', 'burn']) as $event) {
            $this->assertNull($event['card'], 'Tampoco en los eventos de la raíz (robo al empezar el turno de la IA).');
        }
        $this->assertArrayNotHasKey('hand', $body['view']['channels'][1]);
        foreach ($body['steps'] as $step) {
            $this->assertArrayNotHasKey('hand', $step['view']['channels'][1], 'Nunca la mano de la IA.');
            $this->assertArrayHasKey('hand', $step['view']['channels'][0]);
            foreach (collect($step['events'])->where('channel', 1)->whereIn('type', ['draw', 'burn']) as $event) {
                $this->assertNull($event['card'], 'Ni la carta que roba la IA.');
            }
            $visible = collect($step['view']['channels'])->flatMap(fn ($ch) => array_merge(array_column($ch['board'], 'id'), $ch['fallen']))
                ->merge(array_column($step['view']['channels'][0]['hand'], 'id'));
            // Lo que la IA juega a la vista (carta o efecto citados por los eventos) es público aunque le quede otra igual en la mano.
            $cited = collect($step['events'])->flatMap(fn ($e) => [$e['card'] ?? null, $e['source'] ?? null])->filter();
            foreach ($aiHand->diff($visible)->diff($cited)->unique() as $slug) {
                $this->assertArrayNotHasKey($slug, $step['view']['cards'], "La carta oculta {$slug} de la IA no sale en ningún paso.");
            }
            $this->assertDoesNotMatchRegularExpression('/"(seed|rng|deck|deckIds)":/', json_encode($step));
        }
    }

    public function test_ca_p11_f01_a_c15_el_reintento_y_la_recarga_devuelven_lo_mismo(): void
    {
        $user = $this->player();
        $match = $this->start($user);
        $first = $this->act($user, $match, 1, ['type' => 'endTurn'])->assertOk()->json();
        $this->assertNotEmpty($first['steps']);

        $retry = $this->act($user, $match, 1, ['type' => 'endTurn'])->assertOk()->json();
        $this->assertSame($first, $retry, 'Reintentar el mismo seq devuelve la misma respuesta, steps incluidos.');
        $this->assertSame($first, $match->fresh()->last_response);

        $this->actingAs($user)->get("/partidas/{$match->id}")->assertInertia(fn ($page) => $page
            ->where('seq', 1)->where('events', [])->where('view', $first['view']));
    }

    public function test_ca_p11_f01_a_c15_una_respuesta_guardada_sin_steps_se_devuelve_tal_cual(): void
    {
        $user = $this->player();
        $match = $this->start($user);
        $this->act($user, $match, 1, ['type' => 'endTurn'])->assertOk();
        $match = $match->fresh();
        $old = $match->last_response; // como la guardó v0.2 antes de `steps`: eventos de la IA planos
        unset($old['steps']);
        $match->last_response = $old;
        $match->save();

        $this->act($user, $match, 1, ['type' => 'endTurn'])->assertOk()->assertExactJson($old);
        $this->actingAs($user)->get("/partidas/{$match->id}")->assertOk();
    }

    public function test_ca_p11_f01_a_c15_el_margen_de_la_recompensa_cuenta_en_los_64_kb(): void
    {
        $make = fn (int $pad) => [
            'events' => [], 'view' => ['turn' => 1], 'legalActions' => [], 'over' => 'win',
            'steps' => [['events' => [['type' => 'attack', 'channel' => 1]], 'view' => ['turn' => 1, 'cards' => ['x' => str_repeat('a', $pad)]]]],
        ];
        $pad = 63000 - strlen(json_encode(MatchResponse::build(1, $make(0))));

        // Cabe en 64 KB, pero no con lo que se añade al terminar la partida (achievements, xp, levelUp y reward): se recortan los view.
        $size = strlen(json_encode(['seq' => 1, 'events' => [], 'steps' => $make($pad)['steps'], 'view' => ['turn' => 1], 'legalActions' => [], 'over' => 'win']));
        $this->assertGreaterThan(MatchResponse::MAX_BYTES - MatchResponse::END_RESERVE_BYTES, $size);
        $this->assertLessThanOrEqual(MatchResponse::MAX_BYTES, $size);
        $this->assertArrayNotHasKey('view', MatchResponse::build(1, $make($pad))['steps'][0]);
    }

    public function test_ca_p11_f01_a_c15_pasados_64_kb_se_omiten_los_view_intermedios(): void
    {
        $view = ['turn' => 1, 'cards' => ['x' => str_repeat('a', 30000)]];
        $step = fn () => ['events' => [['type' => 'attack', 'channel' => 1]], 'view' => $view];
        $result = ['events' => [], 'view' => $view, 'legalActions' => [], 'over' => null, 'initialView' => ['turn' => 0]];

        $big = MatchResponse::build(1, $result + ['steps' => [$step(), $step(), $step()]]);
        $this->assertCount(3, $big['steps']);
        $this->assertSame(['events' => [['type' => 'attack', 'channel' => 1]]], $big['steps'][0]);
        $this->assertSame($view, $big['view'], 'El view final sigue en la raíz.');
        $this->assertArrayNotHasKey('initialView', $big, 'Sin view en los pasos no hay reproducción: tampoco vista previa (CAP11-F01-AC16).');
        $this->assertLessThan(MatchResponse::MAX_BYTES, strlen(json_encode($big)));

        $small = MatchResponse::build(1, $result + ['steps' => [$step()]]);
        $this->assertArrayHasKey('view', $small['steps'][0]);
        $this->assertSame(['turn' => 0], $small['initialView'], 'En el caso pequeño la vista previa se conserva.');
    }
}
