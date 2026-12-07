<?php

namespace Tests\Feature\Match;

use App\Actions\Jetstream\DeleteUser;
use App\Enums\MatchStatus;
use App\Models\GameMatch;
use App\Models\User;
use App\Services\StarterKit;
use Database\Seeders\CardSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Sustituye a los tests de v0.1 sobre POST /partidas con `result` (ya no existe: el resultado lo fija el servidor, ADR-0006).
 * Las partidas terminadas se crean directamente; que el servidor las lleva hasta el fin se prueba en ServerMatchTest.
 */
class MatchHistoryTest extends TestCase
{
    use RefreshDatabase;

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

    private function record(User $user, ?string $result, MatchStatus $status = MatchStatus::Finished): GameMatch
    {
        $match = new GameMatch;
        $match->user_id = $user->id;
        $match->deck_id = $user->selected_deck_id;
        $match->status = $status;
        $match->result = $result;
        $match->last_response = $status === MatchStatus::Finished ? ['seq' => 1] : null; // lo que deja el servidor al terminar
        $match->turns = $result ? 10 : null;
        $match->seed = bin2hex(random_bytes(16));
        $match->save();

        return $match;
    }

    public function test_ca_p08_f02_a_c01_menu_muestra_totales_de_victorias_y_derrotas(): void
    {
        $user = $this->player();
        foreach (['win', 'win', 'win', 'lose', 'lose', 'draw'] as $result) {
            $this->record($user, $result);
        }
        $this->record($user, null, MatchStatus::Started);
        $this->record($user, null, MatchStatus::Abandoned);

        $this->actingAs($user)->get('/menu')
            ->assertInertia(fn ($page) => $page->where('record.wins', 3)->where('record.losses', 2));
    }

    public function test_ca_p08_f02_a_c01_un_jugador_sin_partidas_tiene_cero_victorias_y_derrotas(): void
    {
        $this->actingAs($this->player())->get('/menu')
            ->assertInertia(fn ($page) => $page->where('record.wins', 0)->where('record.losses', 0));
    }

    public function test_ca_p08_f02_a_c01_los_totales_son_de_cada_jugador(): void
    {
        $uno = $this->player();
        $dos = $this->player();
        $this->record($uno, 'win');
        $this->record($uno, 'win');
        $this->record($dos, 'lose');

        $this->actingAs($uno)->get('/menu')->assertInertia(fn ($page) => $page->where('record.wins', 2)->where('record.losses', 0));
        $this->actingAs($dos)->get('/menu')->assertInertia(fn ($page) => $page->where('record.wins', 0)->where('record.losses', 1));
    }

    public function test_ca_p11_f01_a_c01_el_resultado_ya_no_se_envia_desde_el_cliente(): void
    {
        $user = $this->player();

        $this->actingAs($user)->post('/partidas', ['result' => 'win', 'turns' => 3, 'seed' => 1]);

        $match = GameMatch::sole();
        $this->assertSame(MatchStatus::Started, $match->status);
        $this->assertNull($match->result);
        $this->assertNull($match->turns);
    }

    public function test_ca_p08_f02_a_c01_borrar_el_mazo_conserva_el_historial_y_borrar_la_cuenta_lo_elimina(): void
    {
        $user = $this->player();
        $this->record($user, 'win');

        $this->actingAs($user)->delete('/mazos/'.$user->decks()->sole()->id);
        $this->assertNull(GameMatch::sole()->deck_id);

        app(DeleteUser::class)->delete($user); // borra a mano sus partidas contra la IA (v0.3.1/01)
        $this->assertSame(0, GameMatch::count());
    }

    public function test_ca_p08_f02_a_c01_las_partidas_de_v0_1_se_migran_a_finished(): void
    {
        $user = $this->player();
        $migration = require base_path('database/migrations/2026_11_29_200000_add_server_state_to_matches_table.php');

        // Estado de v0.1: una partida con resultado enviado por el cliente y sin estado de servidor.
        $migration->down();
        DB::table('matches')->insert(['user_id' => $user->id, 'result' => 'win', 'turns' => 12, 'seed' => 5, 'created_at' => '2026-11-01 10:00:00']);
        $migration->up();

        $match = GameMatch::sole();
        $this->assertSame(MatchStatus::Finished, $match->status);
        $this->assertSame(['win', 12], [$match->result, $match->turns]);
        $this->assertSame('2026-11-01 10:00:00', $match->finished_at->format('Y-m-d H:i:s'));
        $this->assertSame('normal', $match->difficulty);
    }
}
