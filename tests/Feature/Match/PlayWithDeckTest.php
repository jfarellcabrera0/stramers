<?php

namespace Tests\Feature\Match;

use App\Models\Card;
use App\Models\User;
use App\Services\DeckBuilder;
use App\Services\DeckSelector;
use App\Services\StarterKit;
use Database\Seeders\CardSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlayWithDeckTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CardSeeder::class);
    }

    /** Jugador con el kit, su mazo de inicio y sin mazo seleccionado. */
    private function playerWithoutSelection(): User
    {
        $user = User::factory()->create();
        app(StarterKit::class)->grant($user);
        $user->forceFill(['selected_deck_id' => null])->save();

        return $user->fresh();
    }

    public function test_ca_p08_f01_a_c01_jugar_con_mazo_seleccionado_abre_partida(): void
    {
        $user = User::factory()->create();
        app(StarterKit::class)->grant($user);
        $deck = $user->decks()->sole();

        $this->actingAs($user)->get('/partida')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Match/Play')
                ->has('cards', 52)
                ->has('deck', 20)
                ->whereType('seed', 'integer')
                ->where('deck', fn ($slugs) => collect($slugs)->sort()->values()->all() === $deck->cards()->pluck('slug')->sort()->values()->all()));
    }

    public function test_ca_p08_f01_a_c03_el_mazo_de_la_partida_es_el_seleccionado_no_otro_del_jugador(): void
    {
        $user = $this->playerWithoutSelection();
        $extra = Card::whereIn('slug', ['raid', 'twitch', 'facturas', 'podcast'])->pluck('id')->all();
        $user->cards()->syncWithoutDetaching($extra);
        $kit = Card::whereIn('slug', config('stramers.starter_kit'))->pluck('id')->all();
        $segundo = app(DeckBuilder::class)->create($user, 'Con memes', [...array_slice($kit, 0, 16), ...$extra]);
        app(DeckSelector::class)->select($user, $segundo);

        $this->actingAs($user->fresh())->get('/partida')
            ->assertInertia(function ($page) use ($segundo) {
                $slugs = collect($page->toArray()['props']['deck'])->sort()->values()->all();
                $this->assertSame($segundo->cards()->pluck('slug')->sort()->values()->all(), $slugs);
                $this->assertContains('raid', $slugs);
            });
    }

    public function test_ca_p08_f01_a_c02_sin_mazo_seleccionado_desactivado_y_elige_un_mazo(): void
    {
        $user = $this->playerWithoutSelection();

        $this->actingAs($user)->get('/partida')
            ->assertRedirect('/menu')
            ->assertSessionHas('warning', 'Elige un mazo');

        $this->actingAs($user)->get('/menu')
            ->assertInertia(fn ($page) => $page->where('selectedDeck', null));

        // El aviso llega al menú tras la redirección.
        $this->actingAs($user)->followingRedirects()->get('/partida')
            ->assertInertia(fn ($page) => $page->component('Menu')->where('flash.warning', 'Elige un mazo'));
    }

    public function test_ca_p08_f01_a_c02_si_se_borra_el_mazo_seleccionado_vuelve_a_pedir_uno(): void
    {
        $user = User::factory()->create();
        app(StarterKit::class)->grant($user);
        $this->actingAs($user)->delete('/mazos/'.$user->decks()->sole()->id);

        $this->actingAs($user->fresh())->get('/partida')->assertRedirect('/menu');
    }

    public function test_el_mazo_de_la_partida_no_se_toma_de_la_peticion(): void
    {
        $user = $this->playerWithoutSelection();
        $ajeno = User::factory()->create();
        app(StarterKit::class)->grant($ajeno);

        $this->actingAs($user)->get('/partida?deck='.$ajeno->decks()->sole()->id.'&seed=1')
            ->assertRedirect('/menu');

        $propio = User::factory()->create();
        app(StarterKit::class)->grant($propio);
        $this->actingAs($propio)->get('/partida?seed=1&deck[]=jagger')
            ->assertInertia(fn ($page) => $page->has('deck', 20)->where('seed', fn ($seed) => $seed !== 1));
    }

    public function test_ca_p01_f02_a_c02_partida_redirige_a_login_sin_sesion(): void
    {
        $this->get('/partida')->assertRedirect('/login');
    }
}
