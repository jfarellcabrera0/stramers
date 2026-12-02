<?php

namespace Tests\Feature\Match;

use App\Models\GameMatch;
use App\Models\User;
use Database\Seeders\CardSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Match\Concerns\BuildsMatchTables;
use Tests\TestCase;

/**
 * Si empieza la IA, su primer turno llega paso a paso (CAP11-F01-AC16, GAP-034, GAP-066). Ejecuta el Node real: sin dobles de test.
 */
class FirstAiTurnTest extends TestCase
{
    use BuildsMatchTables;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CardSeeder::class);
    }

    /** @return array{0: User, 1: GameMatch} una partida nueva en la que empieza la IA (la semilla es del servidor: se reintenta) */
    private function aiStarts(): array
    {
        for ($i = 0; $i < 30; $i++) {
            $user = $this->player();
            $match = $this->start($user);
            if ($match->state['firstChannel'] === 1) {
                return [$user, $match];
            }
        }
        $this->fail('Ninguna semilla hizo empezar a la IA.');
    }

    /** @return array<string, mixed> */
    private function props(User $user, GameMatch $match): array
    {
        $props = [];
        $this->actingAs($user)->get("/partidas/{$match->id}")->assertOk()->assertInertia(function ($page) use (&$props) {
            $props = $page->toArray()['props'];
        });

        return $props;
    }

    public function test_ca_p11_f01_a_c16_partida_que_empieza_la_ia_trae_steps_del_primer_turno(): void
    {
        [$user, $match] = $this->aiStarts();
        $last = $match->last_response;

        $this->assertNotEmpty($last['steps']);
        $this->assertSame(1, $last['initialView']['cur'], 'La pantalla se abre con el turno de la IA aún sin jugar.');
        $this->assertSame(0, end($last['steps'])['view']['cur'], 'El último paso (pasar turno la IA) deja el turno al jugador.');
        $this->assertSame(0, $last['view']['cur'], 'Al terminar es el turno del jugador.');
        $this->assertSame([], array_filter($last['events'], fn ($e) => ($e['channel'] ?? null) === 1 && in_array($e['type'], ['play', 'attack'], true)), 'Las acciones de la IA van en los pasos, no en la raíz.');
        $this->assertNotEmpty($last['legalActions']);

        $props = $this->props($user, $match);
        $this->assertSame($last['initialView'], $props['initialView']);
        $this->assertSame($last['steps'], $props['steps']);
        $this->assertSame($last['view'], $props['view']);
    }

    public function test_ca_p11_f01_a_c16_partida_que_empieza_la_ia_trae_steps_y_view_inicial_sin_informacion_oculta(): void
    {
        [$user, $match] = $this->aiStarts();
        $aiHand = collect($match->state['channels'][1]['hand'])->pluck('id');
        $props = $this->props($user, $match);

        $initial = $props['initialView'];
        $this->assertArrayNotHasKey('hand', $initial['channels'][1]);
        $this->assertArrayHasKey('hand', $initial['channels'][0]);
        $this->assertSame([], $initial['channels'][1]['board'] ?? [], 'Antes del turno de la IA su mesa está vacía.');
        foreach (collect($props['events'])->where('channel', 1)->whereIn('type', ['draw', 'burn']) as $event) {
            $this->assertNull($event['card']);
        }
        $cited = collect($props['events'])->merge(collect($props['steps'])->flatMap(fn ($s) => $s['events']))
            ->flatMap(fn ($e) => [$e['card'] ?? null, $e['source'] ?? null])->filter();
        $visible = collect($initial['channels'][0]['hand'])->pluck('id');
        foreach ($aiHand->diff($visible)->diff($cited)->unique() as $slug) {
            $this->assertArrayNotHasKey($slug, $initial['cards'], "La carta oculta {$slug} de la IA no sale en la vista inicial.");
        }
        $this->assertDoesNotMatchRegularExpression('/"(seed|rng|deck|deckIds)":/', json_encode([$initial, $props['steps'], $props['events']]));
    }

    public function test_ca_p11_f01_a_c16_si_empieza_el_jugador_no_hay_steps_ni_vista_inicial(): void
    {
        for ($i = 0; $i < 30; $i++) {
            $user = $this->player();
            $match = $this->start($user);
            if ($match->state['firstChannel'] === 0) {
                break;
            }
        }
        $this->assertSame(0, $match->state['firstChannel']);
        $props = $this->props($user, $match);

        $this->assertSame([], $props['steps']);
        $this->assertNull($props['initialView']);
    }

    public function test_ca_p11_f01_a_c16_tras_actuar_la_recarga_abre_el_estado_final_sin_steps(): void
    {
        [$user, $match] = $this->aiStarts();

        $this->act($user, $match, 1, ['type' => 'endTurn'])->assertOk();
        $props = $this->props($user, $match);

        $this->assertSame(1, $props['seq']);
        $this->assertSame([], $props['events']);
        $this->assertSame([], $props['steps']);
        $this->assertNull($props['initialView']);
    }

    public function test_ca_p11_f01_a_c16_la_primera_accion_y_su_reintento_siguen_funcionando(): void
    {
        [$user, $match] = $this->aiStarts();

        $first = $this->act($user, $match, 1, ['type' => 'endTurn'])->assertOk()->json();
        $retry = $this->act($user, $match, 1, ['type' => 'endTurn'])->assertOk()->json();

        $this->assertSame($first, $retry);
        $this->assertArrayNotHasKey('initialView', $first);
    }

    public function test_ca_p11_f01_a_c16_una_partida_guardada_antes_de_v0_3_1_se_abre_con_todo_junto(): void
    {
        [$user, $match] = $this->aiStarts();
        $last = $match->last_response;
        unset($last['initialView']);
        $last['steps'] = [];
        $match->forceFill(['last_response' => $last])->save();

        $props = $this->props($user, $match);

        $this->assertNull($props['initialView']);
        $this->assertSame([], $props['steps']);
    }
}
