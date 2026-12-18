<?php

namespace Tests\Feature\Progression;

use App\Enums\PackType;
use App\Models\UnopenedPack;
use Database\Seeders\CardSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Match\Concerns\BuildsMatchTables;
use Tests\Feature\Progression\Concerns\WinsMatches;
use Tests\TestCase;

/** Sobre ganado (GAP-095, v0.6/44): una victoria válida da un sobre Normal sin abrir. Usan el Node real. */
class WonPackTest extends TestCase
{
    use BuildsMatchTables;
    use RefreshDatabase;
    use WinsMatches;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CardSeeder::class);
    }

    public function test_gap095_victoria_valida_da_un_sobre_normal_sin_abrir(): void
    {
        $user = $this->player();

        $match = $this->win($user);

        $pack = UnopenedPack::where('user_id', $user->id)->sole();
        $this->assertSame([PackType::Normal, "match_win:{$match->id}", null], [$pack->pack_type, $pack->reason, $pack->opened_at]);
    }

    public function test_gap095_cada_victoria_da_el_suyo_tambien_pasado_el_tope_diario(): void
    {
        config(['stramers.rewards.daily_cap' => 1]);
        $user = $this->player();

        $this->win($user);
        $this->win($user);

        $this->assertSame(2, UnopenedPack::where('user_id', $user->id)->count());
    }

    public function test_gap095_las_cifras_salen_de_la_configuracion(): void
    {
        config(['stramers.rewards.won_pack' => ['type' => 'super', 'count' => 2]]);
        $user = $this->player();

        $this->win($user);

        $this->assertSame(['super', 'super'], UnopenedPack::where('user_id', $user->id)->get()->map(fn ($p) => $p->pack_type->value)->all());
        $this->finish->assertJsonPath('reward.pack', 'super');
    }

    public function test_gap095_con_cero_no_da_sobre(): void
    {
        config(['stramers.rewards.won_pack.count' => 0]);
        $user = $this->player();

        $this->win($user);

        $this->assertSame(0, UnopenedPack::where('user_id', $user->id)->count());
        $this->finish->assertJsonPath('reward.pack', null);
    }
}
