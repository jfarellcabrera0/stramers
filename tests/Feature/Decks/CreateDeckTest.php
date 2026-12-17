<?php

namespace Tests\Feature\Decks;

use App\Models\Card;
use App\Models\Deck;
use App\Models\User;
use App\Services\DeckBuilder;
use App\Services\MatchService;
use App\Services\StarterKit;
use Database\Seeders\CardSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CreateDeckTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CardSeeder::class);
    }

    /** Jugador con el kit inicial (20 cartas) y sin mazos: la factory no crea mazos. */
    private function player(): User
    {
        $user = User::factory()->create();
        $user->cards()->syncWithoutDetaching(Card::whereIn('slug', config('stramers.starter_kit'))->pluck('id')->all());

        return $user;
    }

    /** @return array<int, int> ids de n cartas de la colección del jugador */
    private function owned(User $user, int $n = 20): array
    {
        return $user->cards()->orderBy('cards.id')->limit($n)->pluck('cards.id')->all();
    }

    public function test_ca_p06_f01_a_c01_crea_mazo_valido_de_20_distintas(): void
    {
        $user = $this->player();
        $ids = $this->owned($user);

        $this->actingAs($user)->get('/mazos/nuevo')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Decks/Builder')->has('cards', 20)
                ->where('cards.0.max_copies', fn ($n) => $n >= 1));

        $this->actingAs($user)->post('/mazos', ['name' => 'Mi mazo', 'cards' => $ids])
            ->assertRedirect('/mazos')
            ->assertSessionHasNoErrors();

        $deck = Deck::where('user_id', $user->id)->sole();
        $this->assertSame('Mi mazo', $deck->name);
        $this->assertEqualsCanonicalizing($ids, $deck->cards()->pluck('cards.id')->all());

        $this->actingAs($user)->get('/mazos')
            ->assertInertia(fn ($page) => $page
                ->component('Decks/Index')
                ->where('decks.0.name', 'Mi mazo')
                ->where('decks.0.cards_count', 20));
    }

    public function test_ca_p06_f01_a_c01_nombre_de_1_a_30_caracteres(): void
    {
        $user = $this->player();
        $ids = $this->owned($user);

        foreach (['A', str_repeat('n', 30)] as $name) {
            $this->actingAs($user)->post('/mazos', ['name' => $name, 'cards' => $ids])->assertSessionHasNoErrors();
        }
        $this->assertSame(2, Deck::count());

        foreach (['', '   ', str_repeat('n', 31)] as $name) {
            $this->actingAs($user)->post('/mazos', ['name' => $name, 'cards' => $ids])->assertSessionHasErrors('name');
        }
        $this->assertSame(2, Deck::count());
    }

    public function test_ca_p06_f01_a_c03_rechaza_carta_no_poseida(): void
    {
        $user = $this->player();
        $ids = $this->owned($user, 19);
        $ids[] = Card::where('slug', 'grefg')->value('id'); // legendaria que el jugador no tiene

        $this->actingAs($user)->post('/mazos', ['name' => 'Trampa', 'cards' => $ids])
            ->assertSessionHasErrors('cards');

        $this->assertSame(0, Deck::count());
    }

    public function test_ca_p06_f01_a_c03_rechaza_no_poseidas_invocaciones_repetidas_y_cantidad_distinta(): void
    {
        $user = $this->player();
        $ids = $this->owned($user);

        $invocacion = Card::where('slug', 'illojuan')->value('id');
        $user->cards()->attach($invocacion); // aunque la tuviera, una invocación no va en un mazo

        $propia = Card::where('slug', 'raid')->value('id');
        $user->cards()->attach($propia);

        $casos = [
            'no poseída' => [[...array_slice($ids, 0, 19), Card::where('slug', 'jagger')->value('id')], 'Solo puedes usar cartas de tu colección'],
            'invocación' => [[...array_slice($ids, 0, 19), $invocacion], 'Las invocaciones no van en el mazo'],
            'copias que no tiene' => [[...array_slice($ids, 0, 19), $ids[0]], 'Hay cartas con más copias de las que tienes o de las permitidas'],
            '19 cartas' => [array_slice($ids, 0, 19), 'Un mazo tiene exactamente 20 cartas'],
            '21 cartas' => [[...$ids, $propia], 'Un mazo tiene exactamente 20 cartas'],
            'sin cartas' => [[], 'Un mazo tiene exactamente 20 cartas'],
        ];

        foreach ($casos as $caso => [$cards, $mensaje]) {
            $this->actingAs($user)->post('/mazos', ['name' => 'Inválido', 'cards' => $cards])
                ->assertSessionHasErrors(['cards' => $mensaje]);

            $this->assertSame(0, Deck::count(), $caso);
            $this->assertSame(0, DB::table('card_deck')->count(), $caso);
        }
    }

    public function test_ca_p06_f01_a_c03_rechaza_ids_que_no_son_numeros_o_no_existen(): void
    {
        $user = $this->player();
        $ids = $this->owned($user, 19);

        foreach ([['abc'], [999999], [['x']], [-1]] as $extra) {
            $this->actingAs($user)->post('/mazos', ['name' => 'Raro', 'cards' => [...$ids, ...$extra]])
                ->assertSessionHasErrors();
        }

        $this->assertSame(0, Deck::count());
    }

    public function test_user_id_del_cliente_se_ignora(): void
    {
        $user = $this->player();
        $otro = $this->player();

        $this->actingAs($user)->post('/mazos', [
            'name' => 'Mío', 'cards' => $this->owned($user), 'user_id' => $otro->id, 'user' => $otro->nick,
        ])->assertSessionHasNoErrors();

        $this->assertSame($user->id, Deck::sole()->user_id);
        $this->assertSame(0, Deck::where('user_id', $otro->id)->count());
    }

    public function test_no_se_pueden_usar_cartas_de_otro_jugador(): void
    {
        $user = $this->player();
        $otro = User::factory()->create();
        $otro->cards()->attach(Card::where('slug', 'grefg')->value('id'));

        $ids = [...$this->owned($user, 19), Card::where('slug', 'grefg')->value('id')];

        $this->actingAs($user)->post('/mazos', ['name' => 'Robado', 'cards' => $ids])->assertSessionHasErrors('cards');
        $this->assertSame(0, Deck::count());
    }

    public function test_el_constructor_solo_ofrece_la_coleccion_del_jugador_sin_invocaciones(): void
    {
        $user = $this->player();
        $user->cards()->attach(Card::where('slug', 'illojuan')->value('id'));
        User::factory()->create()->cards()->attach(Card::where('slug', 'grefg')->value('id'));

        $this->actingAs($user)->get('/mazos/nuevo')->assertInertia(function ($page) {
            $slugs = collect($page->toArray()['props']['cards'])->pluck('slug');
            $this->assertCount(20, $slugs);
            $this->assertNotContains('illojuan', $slugs);
            $this->assertNotContains('grefg', $slugs);
        });
    }

    public function test_el_mazo_se_guarda_de_forma_atomica(): void
    {
        $user = $this->player();

        try {
            // Salta la validación a propósito: un id inexistente rompe la clave foránea al asociar.
            app(DeckBuilder::class)->create($user, 'A medias', [...$this->owned($user, 19), 999999]);
            $this->fail('Debía fallar');
        } catch (QueryException) {
            // esperado
        }

        $this->assertSame(0, Deck::count(), 'No queda un mazo a medias');
        $this->assertSame(0, DB::table('card_deck')->count());
    }

    public function test_mazo_de_inicio_en_el_registro(): void
    {
        $this->post('/register', [
            'name' => 'Recién llegado', 'nick' => 'recien_llegado', 'email' => 'r@example.com',
            'password' => 'password', 'password_confirmation' => 'password',
        ])->assertRedirect('/menu');

        $user = User::where('nick', 'recien_llegado')->firstOrFail();
        $deck = Deck::where('user_id', $user->id)->sole();

        $this->assertSame('Mazo inicial', $deck->name);
        $this->assertSame(20, $deck->cards()->count());
        $this->assertSame(0, $deck->cards()->where('is_token', true)->count());
        $this->assertEqualsCanonicalizing(config('stramers.starter_kit'), $deck->cards()->pluck('slug')->all());
    }

    public function test_el_mazo_de_inicio_se_entrega_una_sola_vez(): void
    {
        $user = User::factory()->create();

        app(StarterKit::class)->grant($user);
        app(StarterKit::class)->grant($user);

        $this->assertSame(1, Deck::where('user_id', $user->id)->count());
    }

    public function test_ca_p01_f02_a_c02_mazos_redirigen_a_login_sin_sesion(): void
    {
        foreach (['/mazos', '/mazos/nuevo'] as $url) {
            $this->get($url)->assertRedirect('/login');
        }
        $this->post('/mazos', [])->assertRedirect('/login');
    }

    public function test_ca_p06_f01_a_c03_copias_hasta_las_que_tiene_y_una_si_es_legendaria(): void
    {
        $user = $this->player();
        $ids = $this->owned($user);
        $user->cards()->updateExistingPivot($ids[0], ['copies' => 2]);
        $legendaria = Card::where('rarity', 'legendaria')->where('is_token', false)->value('id');
        $user->cards()->attach($legendaria, ['copies' => 2]); // dato inconsistente: el tope de rareza manda

        $this->actingAs($user)->post('/mazos', ['name' => 'Dos', 'cards' => [...array_slice($ids, 1, 18), $ids[0], $ids[0]]])
            ->assertSessionHasNoErrors();
        $deck = Deck::where('user_id', $user->id)->sole();
        $this->assertSame(2, (int) $deck->cards()->where('cards.id', $ids[0])->first()->pivot->copies);
        $this->assertCount(20, app(MatchService::class)->slugsOf($deck));

        $this->actingAs($user)->post('/mazos', ['name' => 'Leyenda', 'cards' => [...array_slice($ids, 1, 18), $legendaria, $legendaria]])
            ->assertSessionHasErrors('cards');
        $this->assertSame(1, Deck::count());
    }
}
