<?php

namespace Tests\Feature\Match;

use App\Enums\MatchMode;
use App\Enums\MatchStatus;
use App\Models\GameMatch;
use App\Models\User;
use Database\Seeders\CardSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Match\Concerns\BuildsMatchTables;
use Tests\TestCase;

/**
 * Ofrecer, saltar y repetir el tutorial (v0.4/08, CAP22-F01-AC01 y AC03): el estado vive en `users.tutorial_status` y saltar
 * abandona la partida de tutorial sin recompensa ni efecto en el historial.
 */
class TutorialOfferTest extends TestCase
{
    use BuildsMatchTables;
    use RefreshDatabase;

    private const PLAY_STEPS = [
        ['type' => 'play', 'handIndex' => 2, 'targets' => []],
        ['type' => 'endTurn'],
        ['type' => 'play', 'handIndex' => 3, 'targets' => [52]],
        ['type' => 'attack', 'attacker' => 50, 'target' => 'face'],
        ['type' => 'endTurn'],
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CardSeeder::class);
    }

    private function offered(User $user): bool
    {
        $offer = null;
        $this->actingAs($user->fresh())->get('/menu')->assertOk()->assertInertia(function ($page) use (&$offer) {
            $offer = $page->toArray()['props']['tutorialOffer'];

            return $page;
        });

        return $offer;
    }

    private function startTutorial(User $user): GameMatch
    {
        $this->actingAs($user)->post('/tutorial')->assertRedirect();

        return GameMatch::where('user_id', $user->id)->where('mode', MatchMode::Tutorial->value)->latest('id')->firstOrFail();
    }

    private function finishTutorial(User $user, GameMatch $match): void
    {
        foreach (self::PLAY_STEPS as $i => $action) {
            $this->act($user, $match, $i + 1, $action)->assertOk();
        }
    }

    public function test_ca_p22_f01_a_c01_jugador_nuevo_ve_el_ofrecimiento(): void
    {
        $this->assertTrue($this->offered($this->player()));
    }

    public function test_ca_p22_f01_a_c01_jugador_nuevo_ve_el_ofrecimiento_y_tras_saltar_no(): void
    {
        $user = $this->player();
        $this->assertTrue($this->offered($user));

        $this->actingAs($user)->post('/tutorial/saltar')->assertRedirect(route('menu'));

        $this->assertSame('skipped', $user->fresh()->tutorial_status);
        $this->assertFalse($this->offered($user));
    }

    public function test_ca_p22_f01_a_c01_tras_completarlo_no_se_ofrece_y_queda_completado(): void
    {
        $user = $this->player();
        $this->finishTutorial($user, $this->startTutorial($user));

        $this->assertSame('completed', $user->fresh()->tutorial_status);
        $this->assertFalse($this->offered($user));
    }

    public function test_ca_p22_f01_a_c01_con_otra_partida_en_curso_no_se_ofrece(): void
    {
        $user = $this->player();
        $this->start($user);

        $this->assertFalse($this->offered($user));
    }

    public function test_ca_p22_f01_a_c03_saltar_a_mitad_abandona_la_partida_y_libera_al_jugador(): void
    {
        $user = $this->player();
        $match = $this->startTutorial($user);
        $this->act($user, $match, 1, self::PLAY_STEPS[0])->assertOk();

        $this->actingAs($user)->post('/tutorial/saltar')->assertRedirect(route('menu'));

        $this->assertSame(MatchStatus::Abandoned, $match->fresh()->status);
        $this->assertSame('skipped', $user->fresh()->tutorial_status);
        $this->actingAs($user)->get('/menu')->assertInertia(fn ($page) => $page->where('currentMatch', null));
        // Ya no bloquea «Jugar»: empieza una partida normal, no retoma la del tutorial.
        $this->actingAs($user)->post('/partidas', ['difficulty' => 'normal'])->assertRedirect();
        $this->assertSame(1, GameMatch::where('user_id', $user->id)->where('mode', 'single')->where('status', 'started')->count());
        // Sin recompensa ni historial.
        $this->assertSame(0, $user->matches()->valid()->count());
        $this->assertSame(0, (int) $user->fresh()->xp);
    }

    public function test_ca_p22_f01_a_c03_saltar_no_toca_la_partida_de_otro_modo_ni_la_de_otro_jugador(): void
    {
        $user = $this->player();
        $other = $this->player();
        $single = $this->start($user);
        $theirs = $this->startTutorial($other);

        $this->actingAs($user)->post('/tutorial/saltar')->assertRedirect(route('menu'));

        $this->assertSame(MatchStatus::Started, $single->fresh()->status);
        $this->assertSame(MatchStatus::Started, $theirs->fresh()->status);
        $this->assertSame('pending', $other->fresh()->tutorial_status);
    }

    public function test_ca_p22_f01_a_c03_saltar_tras_completarlo_no_lo_deja_como_saltado(): void
    {
        $user = $this->player();
        $user->forceFill(['tutorial_status' => 'completed'])->save();

        $this->actingAs($user)->post('/tutorial/saltar')->assertRedirect(route('menu'));

        $this->assertSame('completed', $user->fresh()->tutorial_status);
    }

    public function test_ca_p22_f01_a_c03_saltar_a_mitad_y_repetir_desde_mas(): void
    {
        $user = $this->player();
        $first = $this->startTutorial($user);
        $this->actingAs($user)->post('/tutorial/saltar');

        // Repetir crea una partida nueva, distinta de la abandonada.
        $second = $this->startTutorial($user);

        $this->assertNotSame($first->id, $second->id);
        $this->assertSame(MatchStatus::Abandoned, $first->fresh()->status);
        $this->assertSame(MatchStatus::Started, $second->status);
        $this->assertSame('skipped', $user->fresh()->tutorial_status); // repetir no borra que lo saltó

        // Repetir con el tutorial a medias también crea una nueva y abandona la anterior (nunca queda más de una en curso).
        $third = $this->startTutorial($user);
        $this->assertNotSame($second->id, $third->id);
        $this->assertSame(MatchStatus::Abandoned, $second->fresh()->status);
        $this->assertSame(1, GameMatch::where('user_id', $user->id)->where('status', 'started')->count());
    }

    public function test_ca_p22_f01_a_c03_repetir_tras_completarlo_crea_una_partida_nueva(): void
    {
        $user = $this->player();
        $first = $this->startTutorial($user);
        $this->finishTutorial($user, $first);

        $second = $this->startTutorial($user);

        $this->assertNotSame($first->id, $second->id);
        $this->assertSame(MatchStatus::Started, $second->status);
        $this->assertSame('completed', $user->fresh()->tutorial_status);
    }

    public function test_ca_p22_f01_a_c03_repetir_con_otra_partida_en_curso_la_retoma(): void
    {
        $user = $this->player();
        $current = $this->start($user);

        $this->actingAs($user)->post('/tutorial')->assertRedirect(route('match.show', $current));
        $this->assertSame(MatchStatus::Started, $current->fresh()->status);
    }

    public function test_saltar_exige_sesion(): void
    {
        $this->post('/tutorial/saltar')->assertRedirect('/login');
    }
}
