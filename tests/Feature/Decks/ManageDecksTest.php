<?php

namespace Tests\Feature\Decks;

use App\Models\Card;
use App\Models\Deck;
use App\Models\User;
use App\Services\DeckBuilder;
use Database\Seeders\CardSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ManageDecksTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CardSeeder::class);
    }

    /** Jugador con el kit (20 cartas) y algunas cartas más, para poder cambiar el mazo. */
    private function player(): User
    {
        $user = User::factory()->create();
        $slugs = [...config('stramers.starter_kit'), 'raid', 'twitch', 'facturas', 'podcast'];
        $user->cards()->syncWithoutDetaching(Card::whereIn('slug', $slugs)->pluck('id')->all());

        return $user;
    }

    /** @return array<int, int> */
    private function kitIds(User $user): array
    {
        return Card::whereIn('slug', config('stramers.starter_kit'))->orderBy('id')->pluck('id')->all();
    }

    private function deckFor(User $user, string $name = 'Mi mazo'): Deck
    {
        return app(DeckBuilder::class)->create($user, $name, $this->kitIds($user));
    }

    public function test_ca_p06_f02_a_c01_lista_nombre_y_numero_de_cartas(): void
    {
        $user = $this->player();
        $this->deckFor($user, 'Primero');
        $this->deckFor($user, 'Segundo');
        $this->deckFor($this->player(), 'De otro jugador');

        $this->actingAs($user)->get('/mazos')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Decks/Index')
                ->has('decks', 2)
                ->where('decks.0.name', 'Primero')
                ->where('decks.0.cards_count', 20)
                ->where('decks.1.name', 'Segundo')
                ->where('decks.1.cards_count', 20));
    }

    public function test_ca_p06_f02_a_c02_editar_con_mismas_reglas(): void
    {
        $user = $this->player();
        $deck = $this->deckFor($user);
        $ids = $this->kitIds($user);
        $nueva = Card::where('slug', 'raid')->value('id');
        $cambiadas = [...array_slice($ids, 0, 19), $nueva];

        $this->actingAs($user)->get("/mazos/{$deck->id}/editar")
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Decks/Builder')
                ->where('deck.id', $deck->id)
                ->where('deck.name', 'Mi mazo')
                ->has('deck.cards', 20)
                ->has('cards', 24));

        $this->actingAs($user)->put("/mazos/{$deck->id}", ['name' => 'Renombrado', 'cards' => $cambiadas])
            ->assertRedirect('/mazos')
            ->assertSessionHasNoErrors();

        $deck->refresh();
        $this->assertSame('Renombrado', $deck->name);
        $this->assertEqualsCanonicalizing($cambiadas, $deck->cards()->pluck('cards.id')->all());
        $this->assertSame(1, Deck::count(), 'Se edita el mismo mazo, no se crea otro');
    }

    public function test_ca_p06_f02_a_c02_cambiar_solo_el_nombre(): void
    {
        $user = $this->player();
        $deck = $this->deckFor($user);

        $this->actingAs($user)->put("/mazos/{$deck->id}", ['name' => 'Otro nombre', 'cards' => $this->kitIds($user)])
            ->assertSessionHasNoErrors();

        $this->assertSame('Otro nombre', $deck->fresh()->name);
    }

    public function test_ca_p06_f02_a_c02_la_edicion_aplica_las_reglas_de_construccion(): void
    {
        $user = $this->player();
        $deck = $this->deckFor($user);
        $ids = $this->kitIds($user);
        $ajena = Card::where('slug', 'grefg')->value('id');
        $invocacion = Card::where('slug', 'illojuan')->value('id');
        $user->cards()->attach($invocacion);

        $casos = [
            'no poseída' => [[...array_slice($ids, 0, 19), $ajena], 'cards'],
            'invocación' => [[...array_slice($ids, 0, 19), $invocacion], 'cards'],
            'repetidas' => [[...array_slice($ids, 0, 19), $ids[0]], 'cards'],
            '19 cartas' => [array_slice($ids, 0, 19), 'cards'],
            '21 cartas' => [[...$ids, Card::where('slug', 'raid')->value('id')], 'cards'],
        ];

        foreach ($casos as $caso => [$cards, $campo]) {
            $this->actingAs($user)->put("/mazos/{$deck->id}", ['name' => 'Roto', 'cards' => $cards])
                ->assertSessionHasErrors($campo);

            $this->assertSame('Mi mazo', $deck->fresh()->name, $caso);
            $this->assertEqualsCanonicalizing($ids, $deck->cards()->pluck('cards.id')->all(), $caso);
        }

        foreach (['', str_repeat('n', 31)] as $name) {
            $this->actingAs($user)->put("/mazos/{$deck->id}", ['name' => $name, 'cards' => $ids])->assertSessionHasErrors('name');
        }
        $this->assertSame('Mi mazo', $deck->fresh()->name);
    }

    public function test_ca_p06_f02_a_c02_la_edicion_ignora_el_dueno_del_cliente(): void
    {
        $user = $this->player();
        $otro = $this->player();
        $deck = $this->deckFor($user);

        $this->actingAs($user)->put("/mazos/{$deck->id}", [
            'name' => 'Sigue siendo mío', 'cards' => $this->kitIds($user), 'user_id' => $otro->id,
        ])->assertSessionHasNoErrors();

        $this->assertSame($user->id, $deck->fresh()->user_id);
    }

    public function test_ca_p06_f02_a_c02_la_edicion_es_atomica(): void
    {
        $user = $this->player();
        $deck = $this->deckFor($user);
        $antes = $this->kitIds($user);

        try {
            // Salta la validación a propósito: un id inexistente rompe la clave foránea al asociar.
            app(DeckBuilder::class)->update($deck, 'A medias', [...array_slice($antes, 0, 19), 999999]);
            $this->fail('Debía fallar');
        } catch (QueryException) {
            // esperado
        }

        $this->assertSame('Mi mazo', $deck->fresh()->name);
        $this->assertEqualsCanonicalizing($antes, $deck->cards()->pluck('cards.id')->all(), 'No se pierde ninguna carta');
    }

    public function test_ca_p06_f02_a_c03_borrar_con_confirmacion(): void
    {
        $user = $this->player();
        $deck = $this->deckFor($user);
        $otro = $this->deckFor($user, 'Se queda');
        $coleccion = $user->cards()->count();

        $this->actingAs($user)->delete("/mazos/{$deck->id}")->assertRedirect('/mazos');

        $this->assertNull(Deck::find($deck->id));
        $this->assertSame(0, DB::table('card_deck')->where('deck_id', $deck->id)->count(), 'Se borran sus cartas del mazo');
        $this->assertNotNull(Deck::find($otro->id), 'No se borra ningún otro mazo');
        $this->assertSame($coleccion, $user->cards()->count(), 'La colección no cambia');

        $this->actingAs($user)->get('/mazos')->assertInertia(fn ($page) => $page->has('decks', 1)->where('decks.0.name', 'Se queda'));
    }

    public function test_ca_p06_f02_a_c04_ver_editar_borrar_ajeno_404(): void
    {
        $dueno = $this->player();
        $deck = $this->deckFor($dueno);
        $intruso = $this->player();
        $ids = $this->kitIds($intruso);

        $this->actingAs($intruso)->get("/mazos/{$deck->id}/editar")->assertNotFound();
        $this->actingAs($intruso)->put("/mazos/{$deck->id}", ['name' => 'Robado', 'cards' => $ids])->assertNotFound();
        $this->actingAs($intruso)->delete("/mazos/{$deck->id}")->assertNotFound();

        // Con datos inválidos también 404: los errores de validación revelarían que el mazo existe.
        $this->actingAs($intruso)->put("/mazos/{$deck->id}", ['name' => '', 'cards' => []])->assertNotFound();

        $deck->refresh();
        $this->assertSame('Mi mazo', $deck->name);
        $this->assertSame($dueno->id, $deck->user_id);
        $this->assertSame(20, $deck->cards()->count());
    }

    public function test_ca_p06_f02_a_c04_un_mazo_ajeno_y_uno_inexistente_responden_igual(): void
    {
        $deck = $this->deckFor($this->player());
        $intruso = $this->player();

        $ajeno = $this->actingAs($intruso)->get("/mazos/{$deck->id}/editar");
        $inexistente = $this->actingAs($intruso)->get('/mazos/999999/editar');

        $this->assertSame($inexistente->getStatusCode(), $ajeno->getStatusCode());
        $this->assertSame(404, $ajeno->getStatusCode());
    }

    public function test_ca_p01_f02_a_c02_gestion_de_mazos_redirige_a_login_sin_sesion(): void
    {
        $deck = $this->deckFor($this->player());

        $this->get("/mazos/{$deck->id}/editar")->assertRedirect('/login');
        $this->put("/mazos/{$deck->id}", [])->assertRedirect('/login');
        $this->delete("/mazos/{$deck->id}")->assertRedirect('/login');
        $this->assertNotNull(Deck::find($deck->id));
    }
}
