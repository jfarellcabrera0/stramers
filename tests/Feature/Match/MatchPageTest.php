<?php

namespace Tests\Feature\Match;

use App\Models\Card;
use App\Models\User;
use App\Services\StarterKit;
use Database\Seeders\CardSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MatchPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CardSeeder::class);
    }

    /** Jugador con mazo de inicio ya seleccionado: la partida lo exige (v0.1/17). */
    private function player(): User
    {
        $user = User::factory()->create();
        app(StarterKit::class)->grant($user);

        return $user;
    }

    public function test_ca_p08_f01_a_c05_la_partida_recibe_el_catalogo_del_servidor(): void
    {
        $this->actingAs($this->player())->get('/partida')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Match/Play')
                ->has('cards', 52) // el catálogo completo, con las 4 invocaciones
                ->has('cards.0', fn ($card) => $card->hasAll(['slug', 'name', 'category', 'rarity', 'cost', 'atk', 'hp', 'text', 'is_token', 'image_url'])->etc())
                ->has('deck', 20)
                ->whereType('seed', 'integer'));
    }

    public function test_ca_p08_f01_a_c05_un_cambio_en_el_catalogo_llega_a_la_partida(): void
    {
        Card::where('slug', 'raid')->update(['cost' => 7, 'text' => 'Texto cambiado desde administración']);

        $this->actingAs($this->player())->get('/partida')
            ->assertInertia(function ($page) {
                $raid = collect($page->toArray()['props']['cards'])->firstWhere('slug', 'raid');
                $this->assertSame(7, $raid['cost']);
                $this->assertSame('Texto cambiado desde administración', $raid['text']);
            });
    }

    public function test_cada_partida_trae_una_semilla_distinta(): void
    {
        $user = $this->player();
        $seeds = [];
        foreach (range(1, 5) as $i) {
            $this->actingAs($user)->get('/partida')->assertInertia(function ($page) use (&$seeds) {
                $seeds[] = $page->toArray()['props']['seed'];
            });
        }

        $this->assertGreaterThan(1, count(array_unique($seeds)));
    }

    public function test_ca_p01_f02_a_c02_partida_redirige_a_login_sin_sesion(): void
    {
        $this->get('/partida')->assertRedirect('/login');
    }
}
