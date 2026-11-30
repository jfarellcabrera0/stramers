<?php

namespace Tests\Feature\Match;

use App\Enums\MatchStatus;
use App\Models\Card;
use App\Models\GameMatch;
use App\Models\User;
use App\Services\SeedGenerator;
use App\Services\StarterKit;
use Database\Seeders\CardSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * La partida la dirige el servidor (ADR-0006). Estos tests ejecutan el Node real (`resources/js/Game/server/cli.js`):
 * no hay dobles de test.
 */
class ServerMatchTest extends TestCase
{
    use RefreshDatabase;

    private const HIDDEN_KEYS = ['seed', 'rng', 'deck', 'deckIds', 'catalog_snapshot', 'state'];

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

    /** @return array<int, string> Claves prohibidas que aparecen en cualquier nivel de la estructura. */
    private function hiddenKeysIn(mixed $data): array
    {
        $found = [];
        $walk = function ($node) use (&$walk, &$found) {
            if (! is_array($node)) {
                return;
            }
            foreach ($node as $key => $value) {
                if (in_array($key, self::HIDDEN_KEYS, true)) {
                    $found[] = $key;
                }
                $walk($value);
            }
        };
        $walk($data);

        return $found;
    }

    public function test_ca_p11_f01_a_c01_jugar_crea_partida_started_con_semilla_del_servidor(): void
    {
        $user = $this->player();
        $deck = $user->selectedDeck;

        $response = $this->actingAs($user)->post('/partidas', ['seed' => 1, 'deck_id' => 999]); // la dificultad sí la elige el jugador (v0.2/05): ver DifficultyTest

        $match = GameMatch::sole();
        $response->assertRedirect(route('match.show', $match));
        $this->assertSame(MatchStatus::Started, $match->status);
        $this->assertSame([$user->id, $deck->id, 'normal'], [$match->user_id, $match->deck_id, $match->difficulty]);
        $this->assertMatchesRegularExpression('/^[0-9a-f]{32}$/', $match->seed);
        $this->assertNotSame('1', $match->seed, 'La semilla la elige el servidor, no la petición.');
        $this->assertNotNull($match->created_at);
        $this->assertNull($match->result);
        $this->assertNull($match->turns);
        $this->assertSame(0, $match->seq);
        $this->assertCount(Card::count(), $match->catalog_snapshot);
        $this->assertNotEmpty($match->state);
    }

    public function test_ca_p11_f01_a_c14_semilla_de_128_bits_y_unica(): void
    {
        $user = $this->player();
        $seeds = [];
        foreach (range(1, 12) as $i) {
            GameMatch::where('user_id', $user->id)->update(['status' => 'abandoned']); // OT-007: una sola partida en curso por jugador
            $match = $this->start($user);
            $this->assertMatchesRegularExpression('/^[0-9a-f]{32}$/', $match->seed, 'La semilla son 32 caracteres hexadecimales (128 bits).');
            $this->assertIsArray($match->state['rng']);
            $this->assertCount(4, $match->state['rng'], 'El generador del motor tiene 4 enteros de 32 bits de estado.');
            foreach ($match->state['rng'] as $word) {
                $this->assertTrue(is_int($word) && $word >= 0 && $word < 2 ** 32);
            }
            $seeds[] = $match->seed;
        }
        $this->assertCount(12, array_unique($seeds), 'Dos partidas no comparten semilla.');

        // El generador del servidor: 16 bytes del CSPRNG, no 31 bits.
        $generator = new SeedGenerator;
        $many = array_map(fn () => $generator->next(), range(1, 500));
        $this->assertCount(500, array_unique($many));
        foreach ($many as $s) {
            $this->assertMatchesRegularExpression('/^[0-9a-f]{32}$/', $s);
        }
        $this->assertTrue(collect($many)->contains(fn ($s) => hexdec(substr($s, 0, 8)) >= 2 ** 31), 'Los bits altos también se eligen al azar.');
    }

    public function test_ca_p11_f01_a_c01_sin_mazo_seleccionado_no_crea_partida_y_pide_elegir_uno(): void
    {
        $user = $this->player();
        $user->forceFill(['selected_deck_id' => null])->save();

        $this->actingAs($user->fresh())->post('/partidas')
            ->assertRedirect('/menu')
            ->assertSessionHas('warning', 'Elige un mazo');
        $this->assertSame(0, GameMatch::count());
    }

    public function test_ca_p11_f01_a_c01_exige_sesion_y_la_partida_es_solo_de_su_dueño(): void
    {
        $this->post('/partidas')->assertRedirect('/login');

        $match = $this->start($this->player());
        $otro = $this->player();

        $this->actingAs($otro)->get("/partidas/{$match->id}")->assertNotFound();
        $this->actingAs($otro)->postJson("/partidas/{$match->id}/acciones", ['seq' => 1, 'action' => ['type' => 'endTurn']])->assertNotFound();
        $this->assertSame(0, $match->fresh()->seq);
    }

    public function test_ca_p11_f01_a_c07_props_y_respuestas_sin_semilla_rng_orden_de_mazos_ni_mano_de_la_ia(): void
    {
        $match = $this->start($user = $this->player());

        $props = null;
        $this->actingAs($user)->get("/partidas/{$match->id}")->assertOk()->assertInertia(function ($page) use (&$props) {
            $props = $page->toArray()['props'];
        });
        $this->assertSame([], $this->hiddenKeysIn($props));
        $this->assertArrayNotHasKey('hand', $props['view']['channels'][1]);
        $this->assertCount(count($match->state['channels'][0]['hand']), $props['view']['channels'][0]['hand']);
        $this->assertStringNotContainsString($match->seed, json_encode($props));

        $response = $this->actingAs($user)->postJson("/partidas/{$match->id}/acciones", ['seq' => 1, 'action' => ['type' => 'endTurn']])->assertOk();
        $this->assertSame([], $this->hiddenKeysIn($response->json()));
        $this->assertArrayNotHasKey('hand', $response->json('view.channels.1'));
        $aiDraws = collect($response->json('events'))->where('type', 'draw')->where('channel', 1);
        $this->assertNotEmpty($aiDraws);
        $this->assertSame([null], $aiDraws->pluck('card')->unique()->values()->all());
    }

    public function test_ca_p11_f01_a_c09_pasar_turno_devuelve_eventos_del_turno_de_la_ia(): void
    {
        $match = $this->start($user = $this->player());

        $response = $this->actingAs($user)->postJson("/partidas/{$match->id}/acciones", ['seq' => 1, 'action' => ['type' => 'endTurn']])
            ->assertOk()
            ->assertJsonStructure(['seq', 'events', 'view', 'legalActions', 'over']);

        $starts = collect($response->json('events'))->where('type', 'turnStart')->pluck('channel')->all();
        $this->assertContains(1, $starts, 'El servidor juega el turno de la IA.');
        $this->assertSame(1, $response->json('seq'));
        $this->assertSame(0, $response->json('view.cur'), 'Vuelve el turno al jugador.');
        $this->assertContains(['type' => 'endTurn'], $response->json('legalActions'));

        $match->refresh();
        $this->assertSame(1, $match->seq);
        $this->assertSame(0, $match->state['cur']);
        $this->assertSame($response->json('view.turn'), $match->state['turn']);
    }

    public function test_ca_p11_f01_a_c09_pasando_turnos_la_partida_termina_como_finished(): void
    {
        $match = $this->start($user = $this->player());

        $over = null;
        for ($seq = 1; $seq <= 120 && $over === null; $seq++) {
            $over = $this->actingAs($user)->postJson("/partidas/{$match->id}/acciones", ['seq' => $seq, 'action' => ['type' => 'endTurn']])
                ->assertOk()->json('over');
        }

        $this->assertContains($over, GameMatch::RESULTS);
        $match->refresh();
        $this->assertSame(MatchStatus::Finished, $match->status);
        $this->assertSame($over, $match->result);
        $this->assertGreaterThan(0, $match->turns);
        $this->assertNotNull($match->finished_at);

        $this->actingAs($user)->postJson("/partidas/{$match->id}/acciones", ['seq' => $match->seq + 1, 'action' => ['type' => 'endTurn']])->assertStatus(409);
    }

    public function test_ca_p11_f01_a_c09_un_seq_distinto_del_esperado_da_409_con_la_vista_actual_y_no_cambia_nada(): void
    {
        $match = $this->start($user = $this->player());

        $this->actingAs($user)->postJson("/partidas/{$match->id}/acciones", ['seq' => 5, 'action' => ['type' => 'endTurn']])
            ->assertStatus(409)
            ->assertJsonPath('seq', 0)
            ->assertJsonStructure(['view', 'legalActions']);
        $this->assertSame(0, $match->fresh()->seq);
    }
}
