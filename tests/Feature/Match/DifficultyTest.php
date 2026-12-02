<?php

namespace Tests\Feature\Match;

use App\Enums\MatchStatus;
use App\Models\GameMatch;
use App\Models\User;
use App\Services\MatchEngine;
use App\Services\StarterKit;
use Database\Seeders\CardSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Elegir dificultad (CAP12-F01). `start` ejecuta el Node real; solo el test del paso al motor lo envuelve en un espía
 * que delega en el real (no hay doble que sustituya al motor).
 */
class DifficultyTest extends TestCase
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

    private function finished(User $user, string $difficulty, string $result): void
    {
        $match = new GameMatch;
        $match->user_id = $user->id;
        $match->deck_id = $user->selected_deck_id;
        $match->status = MatchStatus::Finished;
        $match->difficulty = $difficulty;
        $match->result = $result;
        $match->last_response = ['seq' => 1];
        $match->turns = 5;
        $match->seed = bin2hex(random_bytes(16));
        $match->save();
    }

    public function test_ca_p12_f01_a_c01_menu_propone_ultima_dificultad_o_normal(): void
    {
        $user = $this->player();

        $this->actingAs($user)->get('/menu')
            ->assertInertia(fn ($page) => $page->where('suggestedDifficulty', 'normal'));

        $this->actingAs($user)->post('/partidas', ['difficulty' => 'hard'])->assertRedirect();
        GameMatch::where('user_id', $user->id)->update(['status' => MatchStatus::Abandoned->value]);

        $this->assertSame('hard', $user->fresh()->last_difficulty);
        $this->actingAs($user->fresh())->get('/menu')
            ->assertInertia(fn ($page) => $page->where('suggestedDifficulty', 'hard'));
    }

    public function test_ca_p12_f01_a_c01_jugar_con_cada_dificultad_la_guarda_en_la_partida(): void
    {
        foreach (['easy', 'normal', 'hard'] as $difficulty) {
            $user = $this->player();

            $this->actingAs($user)->post('/partidas', ['difficulty' => $difficulty])->assertRedirect();

            $match = GameMatch::where('user_id', $user->id)->sole();
            $this->assertSame($difficulty, $match->difficulty);
            $this->actingAs($user)->get("/partidas/{$match->id}")->assertInertia(fn ($page) => $page->where('difficulty', $difficulty));
        }
    }

    public function test_ca_p12_f01_a_c01_sin_dificultad_la_partida_es_normal(): void
    {
        $user = $this->player();

        $this->actingAs($user)->post('/partidas')->assertRedirect();

        $this->assertSame('normal', GameMatch::where('user_id', $user->id)->sole()->difficulty);
    }

    public function test_ca_p12_f01_a_c01_sin_dificultad_se_usa_la_ultima_y_no_se_sobrescribe(): void
    {
        $user = $this->player();
        $this->actingAs($user)->post('/partidas', ['difficulty' => 'hard'])->assertRedirect();
        GameMatch::where('user_id', $user->id)->update(['status' => MatchStatus::Abandoned->value]);

        $this->actingAs($user->fresh())->post('/partidas')->assertRedirect();

        $this->assertSame('hard', GameMatch::where('user_id', $user->id)->latest('id')->first()->difficulty);
        $this->assertSame('hard', $user->fresh()->last_difficulty);
    }

    public function test_ca_p12_f01_a_c01_dificultad_fuera_de_la_lista_devuelve_422_y_no_crea_partida(): void
    {
        $user = $this->player();

        foreach (['imposible', 'HARD', '', ['hard'], 'extreme'] as $bad) {
            $this->actingAs($user)->postJson('/partidas', ['difficulty' => $bad])
                ->assertStatus(422)->assertJsonValidationErrors('difficulty');
        }

        $this->assertSame(0, GameMatch::where('user_id', $user->id)->count());
        $this->assertNull($user->fresh()->last_difficulty);
    }

    public function test_ca_p12_f01_a_c01_la_dificultad_llega_al_motor(): void
    {
        $user = $this->player();
        $seen = [];
        $this->app->instance(MatchEngine::class, new class($seen) extends MatchEngine
        {
            public function __construct(private array &$seen) {}

            public function create(array $snapshot, array $playerDeck, string $difficulty, string $seed): array
            {
                $this->seen[] = $difficulty;

                return parent::create($snapshot, $playerDeck, $difficulty, $seed);
            }
        });

        $this->actingAs($user)->post('/partidas', ['difficulty' => 'hard'])->assertRedirect();

        $this->assertSame(['hard'], $seen);
    }

    public function test_cap12_f01_ac03_el_servidor_juega_turnos_con_cada_dificultad_en_el_motor_real(): void
    {
        foreach (['easy', 'normal', 'hard'] as $difficulty) {
            $user = $this->player();
            $this->actingAs($user)->post('/partidas', ['difficulty' => $difficulty])->assertRedirect();
            $match = GameMatch::where('user_id', $user->id)->sole();

            // Node real: el jugador pasa turno varias veces y la IA responde con su estrategia, sin error.
            for ($seq = 1; $seq <= 3; $seq++) {
                $this->actingAs($user)->postJson("/partidas/{$match->id}/acciones", ['seq' => $seq, 'action' => ['type' => 'endTurn']])->assertOk();
            }
            $this->assertSame(3, $match->fresh()->seq);
        }
    }

    public function test_ca_p12_f01_a_c04_dificultad_guardada_y_vd_por_dificultad(): void
    {
        $user = $this->player();
        foreach ([['easy', 'win'], ['easy', 'win'], ['easy', 'lose'], ['hard', 'lose'], ['normal', 'draw']] as [$difficulty, $result]) {
            $this->finished($user, $difficulty, $result);
        }
        // Otro jugador y una partida abandonada no cuentan.
        $this->finished($this->player(), 'hard', 'win');
        $abandoned = new GameMatch;
        $abandoned->user_id = $user->id;
        $abandoned->deck_id = $user->selected_deck_id;
        $abandoned->status = MatchStatus::Abandoned;
        $abandoned->difficulty = 'hard';
        $abandoned->seed = 99;
        $abandoned->save();
        // Heredada de v0.1: terminada y con resultado, pero sin estado de servidor (GAP-020). No cuenta.
        $legacy = new GameMatch;
        $legacy->user_id = $user->id;
        $legacy->deck_id = $user->selected_deck_id;
        $legacy->status = MatchStatus::Finished;
        $legacy->difficulty = 'hard';
        $legacy->result = 'win';
        $legacy->last_response = null;
        $legacy->seed = 98;
        $legacy->save();

        // Desde v0.4/02 las V/D por dificultad se ven en «Mi perfil», no en Inicio (CAP20-F01-AC02).
        $this->actingAs($user)->get('/jugadores/'.$user->nick)->assertInertia(fn ($page) => $page
            ->where('profile.record.easy', ['wins' => 2, 'losses' => 1])
            ->where('profile.record.normal', ['wins' => 0, 'losses' => 0])
            ->where('profile.record.hard', ['wins' => 0, 'losses' => 1]));
    }
}
