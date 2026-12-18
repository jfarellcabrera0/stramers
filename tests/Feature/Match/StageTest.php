<?php

namespace Tests\Feature\Match;

use App\Models\User;
use Database\Seeders\CardSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Match\Concerns\BuildsMatchTables;
use Tests\TestCase;

/** Escenario compartido (CAP19-F01), con el Node real: sin dobles de test. */
class StageTest extends TestCase
{
    use BuildsMatchTables;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CardSeeder::class);
    }

    private function playAndorra(User $user, bool $stage = true)
    {
        $match = $this->start($user);
        $this->assertTrue($match->state['experiments']['stage']);
        if (! $stage) {
            // Partida guardada, creada antes de que los escenarios se quedaran.
            $state = $match->state;
            $state['experiments']['stage'] = false;
            $match->state = $state;
            $match->save();
            $match = $match->fresh();
        }
        $match = $this->setUpTable($match, ['andorra'], 5);

        return [$match, $this->act($user, $match, $match->seq + 1, ['type' => 'play', 'handIndex' => 0, 'targets' => []])];
    }

    public function test_ca_p19_f01_a_c01_toda_partida_nueva_tiene_escenario_sin_configuracion(): void
    {
        $match = $this->start($this->player());

        // La IA puede abrir jugando un lugar (depende de la semilla): basta con que el escenario exista en estado y vista.
        $this->assertArrayHasKey('stage', $match->state);
        $this->assertArrayHasKey('stage', $match->last_response['view']);
        $this->assertTrue($match->last_response['view']['experiments']['stage']);
    }

    public function test_ca_p19_f01_a_c02_jugar_un_lugar_lo_pone_en_el_escenario_y_echa_el_anterior(): void
    {
        $user = $this->player();
        [$match, $response] = $this->playAndorra($user, true);

        $response->assertOk();
        $match->refresh();
        $this->assertSame(['slug' => 'andorra', 'owner' => 0], $match->state['stage']);
        $this->assertSame(3, $match->state['channels'][0]['bits']);
        $this->assertSame(['slug' => 'andorra', 'owner' => 0], $match->last_response['view']['stage']);

        // Otro escenario encima: el anterior se descarta y `replaced` lo dice.
        $state = $match->state;
        $state['stage'] = ['slug' => 'andorra', 'owner' => 1];
        $match->state = $state;
        $match->save();
        $match = $this->setUpTable($match->fresh(), ['andorra'], 5);
        $this->act($user, $match, $match->seq + 1, ['type' => 'play', 'handIndex' => 0, 'targets' => []])->assertOk();
        $this->assertSame(['slug' => 'andorra', 'owner' => 0], $match->fresh()->state['stage']);
    }

    public function test_ca_p19_f01_a_c03_el_escenario_no_ocupa_hueco_ni_es_objetivo(): void
    {
        [$match] = $this->playAndorra($this->player(), true);

        $this->assertSame([], $match->fresh()->state['channels'][0]['board']);
        $this->assertSame([], $match->fresh()->state['channels'][1]['board']);
    }

    public function test_partidas_guardadas_sin_escenarios_terminan_como_empezaron(): void
    {
        [$match, $response] = $this->playAndorra($this->player(), false);

        $response->assertOk();
        $match->refresh();
        $this->assertNull($match->state['stage']);
        $this->assertSame(['andorra'], array_column($match->state['channels'][0]['board'], 'id'));
        $this->assertSame(2, $match->state['channels'][0]['bits']);
    }
}
