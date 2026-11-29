<?php

namespace Tests\Feature\Collection;

use App\Models\Card;
use App\Models\User;
use App\Services\StarterKit;
use Database\Seeders\CardSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class CollectionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CardSeeder::class);
    }

    /** @return array<string, mixed> */
    private function registration(string $nick = 'recien_llegado'): array
    {
        return [
            'name' => 'Recién llegado',
            'nick' => $nick,
            'email' => "{$nick}@example.com",
            'password' => 'password',
            'password_confirmation' => 'password',
        ];
    }

    public function test_ca_p04_f01_a_c03_registro_entrega_kit_valido(): void
    {
        $this->post('/register', $this->registration())->assertRedirect('/menu');

        $user = User::where('nick', 'recien_llegado')->firstOrFail();
        $cards = $user->cards()->get();

        $this->assertCount(20, $cards);
        $this->assertEqualsCanonicalizing(config('stramers.starter_kit'), $cards->pluck('slug')->all());
    }

    public function test_ca_p04_f01_a_c03_kit_inicial_permite_mazo_de_20_distintas_no_invocacion(): void
    {
        $this->post('/register', $this->registration());

        $user = User::where('nick', 'recien_llegado')->firstOrFail();
        $owned = $user->cards()->where('is_token', false)->pluck('cards.id');

        $this->assertGreaterThanOrEqual(20, $owned->unique()->count());
        $this->assertSame(0, $user->cards()->where('is_token', true)->count());

        // OQ-003 (opción C): 16 comunes y 4 raras. GAP-008 fija cuáles son las 4 raras.
        $this->assertSame(16, $user->cards()->where('rarity', 'comun')->count());
        $this->assertSame(4, $user->cards()->where('rarity', 'rara')->count());
    }

    public function test_ca_p04_f01_a_c03_el_kit_de_la_configuracion_es_valido(): void
    {
        $slugs = config('stramers.starter_kit');

        $this->assertCount(20, $slugs);
        $this->assertSame($slugs, array_values(array_unique($slugs)));

        $cards = Card::whereIn('slug', $slugs)->get();
        $this->assertCount(20, $cards, 'Todos los slugs del kit existen en el catálogo');
        $this->assertSame(0, $cards->where('is_token', true)->count());
    }

    public function test_ca_p04_f01_a_c03_entregar_el_kit_es_idempotente(): void
    {
        $user = User::factory()->create();

        app(StarterKit::class)->grant($user);
        app(StarterKit::class)->grant($user);

        $this->assertSame(20, $user->cards()->count());
    }

    public function test_ca_p04_f01_a_c03_si_falla_el_kit_no_se_crea_el_jugador(): void
    {
        Card::where('slug', config('stramers.starter_kit')[0])->delete();

        $this->withoutExceptionHandling();
        try {
            $this->post('/register', $this->registration());
            $this->fail('Debía fallar');
        } catch (RuntimeException) {
            // esperado
        }

        $this->assertSame(0, User::count());
    }

    public function test_ca_p04_f01_a_c02_una_copia_por_carta(): void
    {
        $user = User::factory()->create();
        $card = Card::where('slug', 'raid')->firstOrFail();

        $user->cards()->attach($card->id);

        $this->expectException(QueryException::class);
        $user->cards()->attach($card->id);
    }

    public function test_ca_p04_f01_a_c02_la_misma_carta_puede_tenerla_otro_jugador(): void
    {
        $card = Card::where('slug', 'raid')->firstOrFail();

        User::factory()->create()->cards()->attach($card->id);
        User::factory()->create()->cards()->attach($card->id);

        $this->assertSame(2, $card->fresh()->loadCount('users')->users_count);
    }

    public function test_ca_p04_f01_a_c01_coleccion_muestra_poseidas_no_poseidas_y_contador(): void
    {
        $user = User::factory()->create();
        app(StarterKit::class)->grant($user);
        $user->cards()->attach(Card::where('slug', 'raid')->value('id')); // 21 cartas

        $this->actingAs($user)->get('/coleccion')
            ->assertOk()
            ->assertInertia(function ($page) {
                $page->component('Collection/Index')
                    ->where('owned', 21)
                    ->where('total', 48)
                    ->has('cards', 48);

                $cards = collect($page->toArray()['props']['cards']);

                $this->assertSame(0, $cards->where('is_token', true)->count(), 'Sin invocaciones');
                $this->assertSame(21, $cards->where('owned', true)->count());
                $this->assertTrue($cards->firstWhere('slug', 'raid')['owned']);
                $this->assertTrue($cards->firstWhere('slug', 'streamer')['owned']);
                $this->assertFalse($cards->firstWhere('slug', 'grefg')['owned']);
                $this->assertFalse($cards->firstWhere('slug', 'jagger')['owned']);

                // Mismo orden que el catálogo: legendaria primero y después por coste.
                $this->assertSame('grefg', $cards[0]['slug']);
            });
    }

    public function test_ca_p04_f01_a_c01_jugador_sin_cartas_ve_todo_atenuado(): void
    {
        $this->actingAs(User::factory()->create())->get('/coleccion')
            ->assertInertia(fn ($page) => $page->where('owned', 0)->where('total', 48));
    }

    public function test_ca_p04_f01_a_c01_no_se_ve_la_coleccion_de_otro_jugador(): void
    {
        $other = User::factory()->create();
        app(StarterKit::class)->grant($other);

        $this->actingAs(User::factory()->create())->get('/coleccion')
            ->assertInertia(fn ($page) => $page->where('owned', 0));
    }

    public function test_ca_p01_f02_a_c02_coleccion_redirige_a_login_sin_sesion(): void
    {
        $this->get('/coleccion')->assertRedirect('/login');
    }
}
