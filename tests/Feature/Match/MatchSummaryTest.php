<?php

namespace Tests\Feature\Match;

use App\Models\User;
use App\Services\Progression;
use Database\Seeders\CardSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Match\Concerns\BuildsMatchTables;
use Tests\Feature\Progression\Concerns\WinsMatches;
use Tests\TestCase;

/**
 * Datos de la pantalla de resultado (CAP23, GAP-095, v0.6/32): cifras de la partida y barra de nivel que llegan con el fin.
 * Usan el Node real.
 */
class MatchSummaryTest extends TestCase
{
    use BuildsMatchTables;
    use RefreshDatabase;
    use WinsMatches;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CardSeeder::class);
    }

    public function test_ca_p23_cifras_el_fin_trae_turnos_cartas_jugadas_y_dano(): void
    {
        $user = $this->player();

        $match = $this->win($user);

        $this->finish->assertJsonPath('summary.cardsPlayed', 1);
        $this->finish->assertJsonPath('summary.damage', 4);
        $this->finish->assertJsonPath('summary.topDamageSource', null);
        $this->assertSame($match->turns, $this->finish->json('summary.turns'));
    }

    public function test_ca_p23_recompensas_el_fin_trae_la_barra_de_nivel_con_la_xp_ganada(): void
    {
        $user = $this->player();
        $user->forceFill(['xp' => 95, 'level' => 1])->save();

        $this->win($user->fresh(), 'easy'); // +30 XP -> 125: nivel 2

        $expected = app(Progression::class)->progressFor((int) User::find($user->id)->xp);
        $this->assertSame(2, $expected['level']);
        $this->finish->assertJsonPath('progress', $expected);
    }
}
