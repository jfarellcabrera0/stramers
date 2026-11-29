<?php

namespace Tests\Feature\Match;

use App\Models\Card;
use App\Models\GameMatch;
use App\Models\User;
use App\Services\DeckBuilder;
use App\Services\DeckSelector;
use App\Services\StarterKit;
use Database\Seeders\CardSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Sustituye a los tests de v0.1 sobre GET /partida: ahora «Jugar» es POST /partidas (ADR-0006). */
class PlayWithDeckTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CardSeeder::class);
    }

    private function playerWithoutSelection(): User
    {
        $user = User::factory()->create();
        app(StarterKit::class)->grant($user);
        $user->forceFill(['selected_deck_id' => null])->save();

        return $user->fresh();
    }

    /** @return array<int, string> Mazo de la partida (mazo y mano del jugador), ordenado. */
    private function deckOf(GameMatch $match): array
    {
        $channel = $match->state['channels'][0];

        return collect($channel['deckIds'])->sort()->values()->all();
    }

    public function test_ca_p08_f01_a_c01_jugar_con_mazo_seleccionado_abre_partida(): void
    {
        $user = User::factory()->create();
        app(StarterKit::class)->grant($user);
        $deck = $user->decks()->sole();

        $this->actingAs($user)->post('/partidas')->assertRedirect();

        $match = GameMatch::sole();
        $this->assertSame($deck->id, $match->deck_id);
        $this->assertSame($deck->cards()->pluck('slug')->sort()->values()->all(), $this->deckOf($match));
    }

    public function test_ca_p08_f01_a_c03_el_mazo_de_la_partida_es_el_seleccionado_no_otro_del_jugador(): void
    {
        $user = $this->playerWithoutSelection();
        $extra = Card::whereIn('slug', ['raid', 'twitch', 'facturas', 'podcast'])->pluck('id')->all();
        $user->cards()->syncWithoutDetaching($extra);
        $kit = Card::whereIn('slug', config('stramers.starter_kit'))->pluck('id')->all();
        $segundo = app(DeckBuilder::class)->create($user, 'Con memes', [...array_slice($kit, 0, 16), ...$extra]);
        app(DeckSelector::class)->select($user, $segundo);

        $this->actingAs($user->fresh())->post('/partidas');

        $match = GameMatch::sole();
        $this->assertSame($segundo->id, $match->deck_id);
        $this->assertSame($segundo->cards()->pluck('slug')->sort()->values()->all(), $this->deckOf($match));
    }

    public function test_ca_p08_f01_a_c02_sin_mazo_seleccionado_desactivado_y_elige_un_mazo(): void
    {
        $user = $this->playerWithoutSelection();

        $this->actingAs($user)->post('/partidas')
            ->assertRedirect('/menu')
            ->assertSessionHas('warning', 'Elige un mazo');
        $this->assertSame(0, GameMatch::count());

        $this->actingAs($user)->get('/menu')
            ->assertInertia(fn ($page) => $page->where('selectedDeck', null));
        $this->actingAs($user)->followingRedirects()->post('/partidas')
            ->assertInertia(fn ($page) => $page->component('Menu')->where('flash.warning', 'Elige un mazo'));
    }

    public function test_ca_p08_f01_a_c02_si_se_borra_el_mazo_seleccionado_vuelve_a_pedir_uno(): void
    {
        $user = User::factory()->create();
        app(StarterKit::class)->grant($user);
        $this->actingAs($user)->delete('/mazos/'.$user->decks()->sole()->id);

        $this->actingAs($user->fresh())->post('/partidas')->assertRedirect('/menu');
    }

    public function test_el_mazo_de_la_partida_no_se_toma_de_la_peticion(): void
    {
        $user = $this->playerWithoutSelection();
        $ajeno = User::factory()->create();
        app(StarterKit::class)->grant($ajeno);

        $this->actingAs($user)->post('/partidas', ['deck_id' => $ajeno->decks()->sole()->id])->assertRedirect('/menu');
        $this->assertSame(0, GameMatch::count());
    }

    public function test_ca_p01_f02_a_c02_partidas_redirige_a_login_sin_sesion(): void
    {
        $this->post('/partidas')->assertRedirect('/login');
        $this->get('/partidas/1')->assertRedirect('/login');
    }
}
