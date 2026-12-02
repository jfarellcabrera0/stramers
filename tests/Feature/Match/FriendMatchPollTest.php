<?php

namespace Tests\Feature\Match;

use App\Models\GameMatch;
use App\Models\User;
use Database\Seeders\CardSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Friends\Concerns\BuildsInvitations;
use Tests\Feature\Match\Concerns\BuildsMatchTables;
use Tests\Feature\Match\Concerns\BuildsPresence;
use Tests\TestCase;

/** Consulta de respaldo del `seq` en una partida entre amigos (v0.3.1/02, CAP18-F02-AC08, GAP-052): `GET /partidas/{match}?seq=1`. */
class FriendMatchPollTest extends TestCase
{
    use BuildsInvitations;
    use BuildsMatchTables;
    use BuildsPresence;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CardSeeder::class);
    }

    private function poll(?User $user, GameMatch $match)
    {
        $request = $user ? $this->actingAs($user) : $this;

        return $request->getJson("/partidas/{$match->id}?seq=1");
    }

    public function test_consulta_de_seq_solo_para_los_jugadores(): void
    {
        [$match, $a, $b] = $this->friendMatch();
        $outsider = $this->player();

        $this->poll(null, $match)->assertUnauthorized();
        $this->poll($outsider, $match)->assertNotFound();
        $this->poll($a, $match)->assertOk();
        $this->poll($b, $match)->assertOk();
    }

    public function test_ca_p18_f02_a_c08_la_respuesta_es_solo_el_seq_actual_sin_datos_de_la_partida(): void
    {
        [$match, $a, $b] = $this->friendMatch();
        $this->poll($b, $match)->assertExactJson(['seq' => 0]);

        GameMatch::whereKey($match->id)->update(['seq' => 4]);
        // Mismo contenido para los dos jugadores: ni vista, ni mano, ni acciones legales, ni datos del rival.
        $this->poll($a, $match)->assertExactJson(['seq' => 4]);
        $this->poll($b, $match)->assertExactJson(['seq' => 4]);
    }

    public function test_ca_p18_f02_a_c08_consultar_no_cuenta_como_latido_ni_cambia_la_partida(): void
    {
        [$match, $a] = $this->friendMatch();
        $before = $match->fresh()->only(['seq', 'status', 'seen_at_0', 'seen_at_1', 'away_channel']);

        $this->poll($a, $match)->assertOk();

        $this->assertSame($before, $match->fresh()->only(['seq', 'status', 'seen_at_0', 'seen_at_1', 'away_channel']));
    }

    public function test_ca_p18_f02_a_c08_contra_la_ia_no_hay_consulta(): void
    {
        $user = $this->player();
        $solo = $this->start($user);

        $this->poll($user, $solo)->assertNotFound();
    }

    public function test_ca_p18_f02_a_c08_la_consulta_tiene_limite_de_frecuencia_propio(): void
    {
        [$match, $a] = $this->friendMatch();

        for ($i = 0; $i < 12; $i++) { // 6 por minuto de uso normal, con margen para volver de segundo plano
            $this->poll($a, $match)->assertOk();
        }
        $this->poll($a, $match)->assertStatus(429);
        // El latido (20 por minuto) tiene su propio contador: la consulta no se lo come.
        $this->beat($a, $match)->assertOk();
    }

    public function test_ca_p18_f02_a_c08_abrir_la_pantalla_no_gasta_el_limite_de_la_consulta(): void
    {
        [$match, $a] = $this->friendMatch();

        for ($i = 0; $i < 12; $i++) {
            $this->poll($a, $match)->assertOk();
        }
        $this->poll($a, $match)->assertStatus(429);
        $this->actingAs($a)->get("/partidas/{$match->id}")->assertOk(); // recargar la página no pasa por el límite
    }
}
