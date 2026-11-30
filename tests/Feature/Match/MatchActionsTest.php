<?php

namespace Tests\Feature\Match;

use App\Enums\MatchStatus;
use App\Models\Card;
use App\Models\GameMatch;
use App\Models\User;
use App\Services\MatchEngine;
use Database\Seeders\CardSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\RateLimiter;
use Tests\Feature\Match\Concerns\BuildsMatchTables;
use Tests\TestCase;

/**
 * Jugar cartas, atacar, reintentos y fin de la partida en el servidor (v0.2/02); la validación está en MatchActionValidationTest.
 * Todo corre con el Node real (`resources/js/Game/server/cli.js`); el único doble de test es el de la carrera
 * entre dos peticiones, que queda pendiente de integración (SQLite no la reproduce).
 */
class MatchActionsTest extends TestCase
{
    use BuildsMatchTables;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CardSeeder::class);
        RateLimiter::clear('match');
    }

    public function test_ca_p11_f01_a_c08_jugar_carta_y_atacar_por_servidor(): void
    {
        $match = $this->start($user = $this->player());
        $match = $this->setUpTable($match, ['horcus', 'espectador'], 5, [$this->unit(901, 'espectador', 3, 3)], [$this->unit(902, 'roedor', 1, 1)]);

        // 1) Jugar una carta con objetivo: Horcus destruye a Roedor; cambian la mesa, los bits y la mano.
        $played = $this->act($user, $match, 1, ['type' => 'play', 'handIndex' => 0, 'targets' => [902]])->assertOk();
        $types = collect($played->json('events'))->pluck('type')->all();
        $this->assertSame(1, $played->json('seq'));
        $this->assertContains('play', $types);
        $this->assertContains('death', $types);
        $this->assertSame(2, $played->json('view.channels.0.bits'), 'Horcus cuesta 3 de los 5 bits.');
        $this->assertSame([], $played->json('view.channels.1.board'));
        $this->assertSame(['espectador', 'horcus'], collect($played->json('view.channels.0.board'))->pluck('id')->sort()->values()->all());
        $this->assertSame(['espectador'], collect($played->json('view.channels.0.hand'))->pluck('id')->all());
        $this->assertSame(0, $played->json('view.cur'), 'Jugar no pasa el turno: la IA no actúa.');
        $this->assertContains(['type' => 'attack', 'attacker' => 901, 'target' => 'face'], $played->json('legalActions'));

        // 2) Atacar con un creador listo, a los viewers del rival.
        $hit = $this->act($user, $match, 2, ['type' => 'attack', 'attacker' => 901, 'target' => 'face'])->assertOk();
        $this->assertSame(17, $hit->json('view.channels.1.viewers'));
        $this->assertContains('attack', collect($hit->json('events'))->pluck('type')->all());
        $this->assertNotContains(['type' => 'attack', 'attacker' => 901, 'target' => 'face'], $hit->json('legalActions'), 'Ya ha atacado.');

        // 3) Lo guardado es lo mismo que se respondió.
        $fresh = $match->fresh();
        $this->assertSame(2, $fresh->seq);
        $this->assertSame($hit->json('view'), $fresh->last_response['view']);
        $this->assertSame(17, $fresh->state['channels'][1]['viewers']);
    }

    public function test_ca_p11_f01_a_c08_cada_accion_de_legal_actions_es_aceptada_por_el_servidor(): void
    {
        $match = $this->start($user = $this->player());
        $match = $this->setUpTable($match, ['espectador', 'piromancia', 'horcus', 'lag'], 9, [$this->unit(901, 'xokas', 4, 4)], [$this->unit(902, 'roedor', 1, 1), $this->unit(903, 'xokas', 4, 4)]);
        // Una primera acción gratis da la lista de acciones legales del punto de partida.
        $first = $this->act($user, $match, 1, ['type' => 'play', 'handIndex' => 0, 'targets' => []])->assertOk();
        $legal = $first->json('legalActions');
        $this->assertNotEmpty(array_filter($legal, fn ($a) => $a['type'] === 'play' && count($a['targets']) === 2), 'Piromancia pide dos objetivos.');
        $this->assertNotEmpty(array_filter($legal, fn ($a) => $a['type'] === 'attack'));
        $saved = $match->fresh();

        foreach ($legal as $action) {
            // Cada acción se prueba desde el mismo punto: se restaura lo guardado tras la primera.
            GameMatch::whereKey($match->id)->update(['seq' => 1, 'state' => json_encode($saved->state), 'last_response' => json_encode($saved->last_response)]);
            $this->act($user, $match, 2, $action)->assertOk();
        }
    }

    public function test_ca_p11_f01_a_c11_mismo_seq_misma_respuesta_y_seq_distinto_409(): void
    {
        $match = $this->start($user = $this->player());
        $match = $this->setUpTable($match, ['horcus'], 5, [], [$this->unit(902, 'roedor', 1, 1)]);
        $play = ['type' => 'play', 'handIndex' => 0, 'targets' => [902]];

        $first = $this->act($user, $match, 1, $play)->assertOk();
        $guardado = $match->fresh();

        // Reintento con el mismo seq: misma respuesta, sin aplicar nada otra vez (si se aplicara, la mano estaría vacía y daría 422).
        $retry = $this->act($user, $match, 1, $play)->assertOk();
        $this->assertSame($first->getContent(), $retry->getContent());
        $this->assertSame([1, $guardado->state], [$match->fresh()->seq, $match->fresh()->state]);
        $this->assertSame(2, $retry->json('view.channels.0.bits'), 'No se cobra dos veces.');

        // Un seq atrasado o adelantado da 409 con la vista actual y no cambia nada.
        $this->act($user, $match, 2, ['type' => 'endTurn'])->assertOk();
        $actual = $match->fresh();
        foreach ([1, 7] as $seq) {
            $this->act($user, $match, $seq, $play)->assertStatus(409)->assertJsonPath('seq', 2)->assertJsonStructure(['view', 'legalActions']);
        }
        $this->assertSame([2, $actual->state], [$match->fresh()->seq, $match->fresh()->state]);
    }

    /** Doble de test: la acción rival llega a guardarse mientras esta ejecuta el motor. La carrera real queda pendiente de integración. */
    public function test_ca_p11_f01_a_c11_mismo_seq_misma_respuesta_y_concurrentes_serializadas(): void
    {
        $match = $this->start($user = $this->player());
        $match = $this->setUpTable($match, ['horcus'], 5, [], [$this->unit(902, 'roedor', 1, 1)]);
        $engine = new class extends MatchEngine
        {
            public int $matchId = 0;

            public int $savedSeq = 1;

            public function act(array $snapshot, array $state, array $action, string $difficulty): array
            {
                $result = parent::act($snapshot, $state, $action, $difficulty);
                GameMatch::whereKey($this->matchId)->update(['seq' => $this->savedSeq, 'last_response' => json_encode(['seq' => $this->savedSeq, 'ganadora' => true])]);

                return $result;
            }
        };
        $engine->matchId = $match->id;
        $this->app->instance(MatchEngine::class, $engine);
        $antes = $match->state;

        // La ganadora guardó el mismo seq (un reintento a la vez): esta recibe su respuesta, no un error.
        $this->act($user, $match, 1, ['type' => 'play', 'handIndex' => 0, 'targets' => [902]])->assertOk()->assertJsonPath('ganadora', true);
        $this->assertSame($antes, $match->fresh()->state, 'La que pierde no guarda su estado.');

        // La ganadora guardó otro seq: esta recibe 409.
        GameMatch::whereKey($match->id)->update(['seq' => 0, 'last_response' => json_encode($match->last_response)]);
        $engine->savedSeq = 2;
        $this->act($user, $match, 1, ['type' => 'play', 'handIndex' => 0, 'targets' => [902]])->assertStatus(409)->assertJsonPath('seq', 2);
        $this->assertSame($antes, $match->fresh()->state);
    }

    public function test_ca_p11_f01_a_c12_partida_terminada_en_servidor_es_valida_y_cuenta_en_vd(): void
    {
        $user = $this->player();
        $ganada = $this->setUpTable($this->start($user), ['espectador'], 3, [$this->unit(901, 'xokas', 4, 4)], [], 3);
        $this->act($user, $ganada, 1, ['type' => 'play', 'handIndex' => 0, 'targets' => []])->assertOk();
        $fin = $this->act($user, $ganada, 2, ['type' => 'attack', 'attacker' => 901, 'target' => 'face'])->assertOk();

        $this->assertSame('win', $fin->json('over'));
        $this->assertSame([], $fin->json('legalActions'));
        $ganada->refresh();
        $this->assertSame([MatchStatus::Finished, 'win'], [$ganada->status, $ganada->result]);
        $this->assertGreaterThan(0, $ganada->turns);
        $this->assertLessThanOrEqual(200, $ganada->turns);
        $this->assertNotNull($ganada->finished_at);
        $this->assertSame(['espectador'], $ganada->stats['cardsPlayed']);
        $this->act($user, $ganada, 3, ['type' => 'endTurn'])->assertStatus(409);

        // Una derrota: el único creador del rival remata los viewers del jugador en su turno.
        $perdida = $this->setUpTable($this->start($user), [], 1, [], [$this->unit(902, 'xokas', 9, 9)]);
        $state = $perdida->state;
        $state['channels'][0]['viewers'] = 1;
        $perdida->state = $state;
        $perdida->save();
        $this->act($user, $perdida, 1, ['type' => 'endTurn'])->assertOk()->assertJsonPath('over', 'lose');
        $this->assertSame([MatchStatus::Finished, 'lose'], [$perdida->fresh()->status, $perdida->fresh()->result]);

        $this->actingAs($user)->get('/menu')->assertInertia(fn ($page) => $page->where('record.wins', 1)->where('record.losses', 1));
    }

    public function test_ca_p11_f01_a_c12_solo_las_partidas_finished_del_servidor_cuentan_en_victorias_y_derrotas(): void
    {
        $user = $this->player();
        $filas = [
            [MatchStatus::Started, 'win', ['seq' => 0]],
            [MatchStatus::Abandoned, 'win', ['seq' => 0]],
            [MatchStatus::Abandoned, 'lose', ['seq' => 0]],
            [MatchStatus::Started, 'lose', ['seq' => 0]],
            [MatchStatus::Finished, 'win', null], // heredada de v0.1: resultado enviado por el navegador, sin estado de servidor (GAP-020)
            [MatchStatus::Finished, 'lose', null],
        ];
        foreach ($filas as $i => [$status, $result, $last]) {
            $match = new GameMatch;
            $match->user_id = $user->id;
            $match->deck_id = $user->selected_deck_id;
            $match->status = $status;
            $match->result = $result; // un resultado fuera de una partida válida no debe contar
            $match->last_response = $last;
            $match->seed = 100 + $i;
            $match->save();
        }

        $this->actingAs($user)->get('/menu')->assertInertia(fn ($page) => $page->where('record.wins', 0)->where('record.losses', 0));
    }

    public function test_ca_p11_f01_a_c13_editar_carta_durante_partida_no_cambia_la_partida(): void
    {
        $user = $this->player();
        $match = $this->setUpTable($this->start($user), ['xokas'], 10);
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();
        $xokas = Card::where('slug', 'xokas')->firstOrFail();

        $this->actingAs($admin)->put("/admin/cartas/{$xokas->id}", [
            'name' => 'Xokas Editado', 'category' => $xokas->category, 'rarity' => $xokas->rarity, 'cost' => 0, 'atk' => 30, 'hp' => 30, 'text' => 'Otro texto',
        ])->assertSessionHasNoErrors();
        $this->assertSame([0, 30], [$xokas->fresh()->cost, $xokas->fresh()->atk]);

        // Efecto en la partida: se cobra el coste de antes y la carta entra con el daño y la vida de antes.
        $played = $this->act($user, $match, 1, ['type' => 'play', 'handIndex' => 0, 'targets' => []])->assertOk();
        $this->assertSame(6, $played->json('view.channels.0.bits'), 'Xokas costaba 4, no 0.');
        $unit = collect($played->json('view.channels.0.board'))->firstWhere('id', 'xokas');
        $this->assertSame([4, 4], [$unit['atk'], $unit['hp']]);
        $this->assertSame('ElXokas', $played->json('view.cards.xokas.name'));

        // La pantalla de la partida también sigue con lo del inicio, y una partida nueva ya usa lo editado.
        $this->actingAs($user)->get("/partidas/{$match->id}")->assertInertia(fn ($page) => $page->where('view.cards.xokas.cost', 4));
        GameMatch::where('user_id', $user->id)->update(['status' => 'abandoned']); // OT-007: una sola partida en curso por jugador
        $this->assertSame(0, collect($this->start($user)->catalog_snapshot)->firstWhere('slug', 'xokas')['cost']);
    }

    public function test_ca_p11_f01_a_c08_una_partida_completa_jugando_cartas_y_atacando_termina_en_el_servidor(): void
    {
        $this->withoutMiddleware(ThrottleRequests::class);
        $match = $this->start($user = $this->player());
        $last = $match->last_response;

        for ($seq = 1; $seq <= 400 && $last['over'] === null; $seq++) {
            $legal = collect($last['legalActions']);
            // Prefiere atacar a los viewers, luego jugar cartas y, si no queda nada, pasa el turno.
            $action = $legal->first(fn ($a) => $a['type'] === 'attack' && $a['target'] === 'face')
                ?? $legal->firstWhere('type', 'play')
                ?? ['type' => 'endTurn'];
            $last = $this->act($user, $match, $seq, $action)->assertOk()->json();
        }

        $this->assertContains($last['over'], GameMatch::RESULTS);
        $this->assertSame(MatchStatus::Finished, $match->fresh()->status);
        $this->assertSame($last['over'], $match->fresh()->result);
    }
}
