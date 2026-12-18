<?php

namespace Tests\Feature\Collection;

use App\Models\Card;
use App\Models\Deck;
use App\Models\User;
use App\Services\DeckSelector;
use Database\Seeders\CardSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AddToDeckTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CardSeeder::class);
    }

    /** Jugador con un mazo seleccionado de $count cartas y las cartas $extra en la colección. */
    private function playerWithDeck(int $count, array $extra = []): array
    {
        $user = User::factory()->create();
        $cards = Card::catalog()->get();
        $user->cards()->attach($cards->take(22)->pluck('id'));
        $deck = $user->decks()->create(['name' => 'Mi mazo']);
        $deck->cards()->attach($cards->take($count)->pluck('id'));
        app(DeckSelector::class)->select($user, $deck);

        return [$user, $deck, $cards];
    }

    public function test_cap23_gap095_add_la_ficha_anade_al_mazo_seleccionado_si_cabe(): void
    {
        [$user, $deck, $cards] = $this->playerWithDeck(19);
        $card = $cards[19];

        $this->actingAs($user)->post("/coleccion/{$card->slug}/anadir-al-mazo")->assertSessionHasNoErrors();

        $this->assertSame(20, $deck->cards()->count());
        $this->assertTrue($deck->cards()->whereKey($card->id)->exists());
    }

    public function test_cap23_gap095_add_no_cabe_en_un_mazo_de_20(): void
    {
        [$user, $deck, $cards] = $this->playerWithDeck(20);

        $this->actingAs($user)->post("/coleccion/{$cards[20]->slug}/anadir-al-mazo")->assertSessionHasErrors('deck');

        $this->assertSame(20, $deck->cards()->count());
    }

    public function test_cap23_gap095_add_no_anade_una_carta_que_no_tiene_ni_repetida(): void
    {
        [$user, $deck, $cards] = $this->playerWithDeck(19);
        $missing = $cards[40];

        $this->actingAs($user)->post("/coleccion/{$missing->slug}/anadir-al-mazo")->assertSessionHasErrors('deck');
        $this->actingAs($user)->post("/coleccion/{$cards[0]->slug}/anadir-al-mazo")->assertSessionHasErrors('deck');

        $this->assertSame(19, $deck->cards()->count());
    }

    public function test_cap23_gap095_add_sin_mazo_seleccionado_da_error(): void
    {
        $user = User::factory()->create();
        $card = Card::catalog()->first();
        $user->cards()->attach($card->id);

        $this->actingAs($user)->post("/coleccion/{$card->slug}/anadir-al-mazo")->assertSessionHasErrors('deck');
    }

    public function test_cap23_gap095_add_la_coleccion_expone_el_mazo_seleccionado(): void
    {
        [$user, $deck] = $this->playerWithDeck(5);

        $this->actingAs($user)->get('/coleccion')->assertInertia(fn ($page) => $page
            ->where('deck.id', $deck->id)->where('deck.name', 'Mi mazo')->has('deck.slugs', 5));
    }

    public function test_cap23_gap095_add_requiere_sesion(): void
    {
        $this->post('/coleccion/raid/anadir-al-mazo')->assertRedirect('/login');
        $this->assertSame(0, Deck::count());
    }

    public function test_v06_43_add_suma_una_segunda_copia_si_la_tienes_y_no_es_legendaria(): void
    {
        [$user, $deck, $cards] = $this->playerWithDeck(10);
        $card = $cards->take(10)->first(fn ($c) => $c->rarity !== 'legendaria');
        $user->cards()->updateExistingPivot($card->id, ['copies' => 2]);

        $this->actingAs($user)->post("/coleccion/{$card->slug}/anadir-al-mazo")->assertSessionHasNoErrors();
        $this->assertSame(2, (int) $deck->cards()->whereKey($card->id)->first()->pivot->copies);

        $this->actingAs($user)->post("/coleccion/{$card->slug}/anadir-al-mazo")->assertSessionHasErrors();
        $this->assertSame(2, (int) $deck->cards()->whereKey($card->id)->first()->pivot->copies);
    }

    public function test_v06_43_add_no_pasa_de_las_copias_que_tienes(): void
    {
        [$user, $deck, $cards] = $this->playerWithDeck(10);
        $card = $cards->take(10)->first(fn ($c) => $c->rarity !== 'legendaria');

        $this->actingAs($user)->post("/coleccion/{$card->slug}/anadir-al-mazo")->assertSessionHasErrors();
        $this->assertSame(1, (int) $deck->cards()->whereKey($card->id)->first()->pivot->copies);
    }
}
