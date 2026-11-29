<?php

namespace Tests\Feature\Decks;

use App\Models\Card;
use App\Models\Deck;
use App\Models\User;
use App\Services\DeckBuilder;
use App\Services\DeckSelector;
use Database\Seeders\CardSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SelectDeckTest extends TestCase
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
        $user->cards()->syncWithoutDetaching(Card::whereIn('slug', config('stramers.starter_kit'))->pluck('id')->all());

        return $user;
    }

    private function deckFor(User $user, string $name): Deck
    {
        $ids = Card::whereIn('slug', config('stramers.starter_kit'))->pluck('id')->all();

        return app(DeckBuilder::class)->create($user, $name, $ids);
    }

    public function test_ca_p06_f03_a_c01_solo_uno_seleccionado(): void
    {
        $user = $this->player();
        $a = $this->deckFor($user, 'Mazo A');
        $b = $this->deckFor($user, 'Mazo B');
        $this->assertNull($user->fresh()->selected_deck_id);

        $this->actingAs($user)->post("/mazos/{$a->id}/seleccionar")->assertRedirect('/mazos');
        $this->assertSame($a->id, $user->fresh()->selected_deck_id);

        $this->actingAs($user)->post("/mazos/{$b->id}/seleccionar")->assertRedirect('/mazos');
        $this->assertSame($b->id, $user->fresh()->selected_deck_id, 'Seleccionar otro sustituye al anterior');

        $this->actingAs($user)->get('/mazos')->assertInertia(fn ($page) => $page
            ->where('selectedDeck', $b->id)
            ->where('decks.0.id', $a->id)
            ->where('decks.1.id', $b->id));
    }

    public function test_ca_p06_f03_a_c01_seleccionar_dos_veces_el_mismo_es_inocuo(): void
    {
        $user = $this->player();
        $a = $this->deckFor($user, 'Mazo A');

        $this->actingAs($user)->post("/mazos/{$a->id}/seleccionar");
        $this->actingAs($user)->post("/mazos/{$a->id}/seleccionar")->assertRedirect('/mazos');

        $this->assertSame($a->id, $user->fresh()->selected_deck_id);
    }

    public function test_ca_p06_f03_a_c01_la_seleccion_es_de_cada_jugador(): void
    {
        $uno = $this->player();
        $dos = $this->player();
        $a = $this->deckFor($uno, 'Mazo A');
        $b = $this->deckFor($dos, 'Mazo B');

        $this->actingAs($uno)->post("/mazos/{$a->id}/seleccionar");
        $this->actingAs($dos)->post("/mazos/{$b->id}/seleccionar");

        $this->assertSame($a->id, $uno->fresh()->selected_deck_id);
        $this->assertSame($b->id, $dos->fresh()->selected_deck_id);
    }

    public function test_ca_p06_f03_a_c02_menu_muestra_mazo_seleccionado(): void
    {
        $user = $this->player();
        $a = $this->deckFor($user, 'Mi mazo de guerra');

        $this->actingAs($user)->get('/menu')->assertInertia(fn ($page) => $page->where('selectedDeck', null));

        $this->actingAs($user)->post("/mazos/{$a->id}/seleccionar");

        $this->actingAs($user)->get('/menu')->assertInertia(fn ($page) => $page->where('selectedDeck', 'Mi mazo de guerra'));
    }

    public function test_ca_p06_f02_a_c03_borrar_mazo_seleccionado_deja_null(): void
    {
        $user = $this->player();
        $a = $this->deckFor($user, 'Mazo A');
        $b = $this->deckFor($user, 'Mazo B');
        $this->actingAs($user)->post("/mazos/{$a->id}/seleccionar");

        $this->actingAs($user)->delete("/mazos/{$a->id}")->assertRedirect('/mazos');

        $this->assertNull($user->fresh()->selected_deck_id, 'Se queda sin mazo seleccionado');
        $this->assertNotNull(Deck::find($b->id));
        $this->actingAs($user)->get('/menu')->assertInertia(fn ($page) => $page->where('selectedDeck', null));
    }

    public function test_borrar_otro_mazo_no_cambia_la_seleccion(): void
    {
        $user = $this->player();
        $a = $this->deckFor($user, 'Mazo A');
        $b = $this->deckFor($user, 'Mazo B');
        $this->actingAs($user)->post("/mazos/{$a->id}/seleccionar");

        $this->actingAs($user)->delete("/mazos/{$b->id}");

        $this->assertSame($a->id, $user->fresh()->selected_deck_id);
    }

    public function test_no_puede_seleccionar_mazo_ajeno_404(): void
    {
        $dueno = $this->player();
        $deck = $this->deckFor($dueno, 'Ajeno');
        $intruso = $this->player();

        $this->actingAs($intruso)->post("/mazos/{$deck->id}/seleccionar")->assertNotFound();
        $this->actingAs($intruso)->post('/mazos/999999/seleccionar')->assertNotFound();

        $this->assertNull($intruso->fresh()->selected_deck_id);
        $this->assertNull($dueno->fresh()->selected_deck_id);
    }

    public function test_el_servicio_solo_selecciona_mazos_propios(): void
    {
        $dueno = $this->player();
        $deck = $this->deckFor($dueno, 'Ajeno');
        $otro = $this->player();

        $this->expectException(\InvalidArgumentException::class);
        app(DeckSelector::class)->select($otro, $deck);
    }

    public function test_seleccionar_requiere_sesion(): void
    {
        $deck = $this->deckFor($this->player(), 'Mazo');

        $this->post("/mazos/{$deck->id}/seleccionar")->assertRedirect('/login');
    }

    public function test_el_mazo_seleccionado_no_se_asigna_por_peticion(): void
    {
        $dueno = $this->player();
        $ajeno = $this->deckFor($dueno, 'Ajeno');

        $this->post('/register', [
            'name' => 'Intruso', 'nick' => 'intruso', 'email' => 'i@example.com',
            'password' => 'password', 'password_confirmation' => 'password',
            'selected_deck_id' => $ajeno->id,
        ]);

        $intruso = User::where('email', 'i@example.com')->firstOrFail();
        $propio = Deck::where('user_id', $intruso->id)->sole();
        $this->assertSame($propio->id, $intruso->selected_deck_id, 'Solo el mazo de inicio propio');

        $this->actingAs($intruso)->put('/user/profile-information', [
            'name' => 'Intruso', 'nick' => 'intruso', 'email' => 'i@example.com', 'selected_deck_id' => $ajeno->id,
        ]);

        $this->assertSame($propio->id, $intruso->fresh()->selected_deck_id);
        $this->assertNotContains('selected_deck_id', (new User)->getFillable());
    }

    public function test_el_mazo_de_inicio_queda_seleccionado_en_el_registro(): void
    {
        $this->post('/register', [
            'name' => 'Recién llegado', 'nick' => 'recien_llegado', 'email' => 'r@example.com',
            'password' => 'password', 'password_confirmation' => 'password',
        ])->assertRedirect('/menu');

        $user = User::where('nick', 'recien_llegado')->firstOrFail();

        $this->assertSame(Deck::where('user_id', $user->id)->sole()->id, $user->selected_deck_id);
        $this->get('/menu')->assertInertia(fn ($page) => $page->where('selectedDeck', 'Mazo inicial'));
    }

    public function test_borrar_la_cuenta_con_mazo_seleccionado_funciona(): void
    {
        $user = $this->player();
        $a = $this->deckFor($user, 'Mazo A');
        $this->actingAs($user)->post("/mazos/{$a->id}/seleccionar");

        $user->delete();

        $this->assertSame(0, Deck::count());
        $this->assertNull(User::find($user->id));
    }
}
