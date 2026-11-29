<?php

namespace Tests\Feature\Catalog;

use App\Models\Card;
use App\Models\User;
use Database\Seeders\CardSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CardSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_ca_p02_f01_a_c01_siembra_crea_52_cartas_con_valores_del_prototipo(): void
    {
        $this->seed(CardSeeder::class);

        $this->assertSame(52, Card::count());

        $raid = Card::where('slug', 'raid')->firstOrFail();
        $this->assertSame(4, $raid->cost);
        $this->assertSame('Raid', $raid->name);
        $this->assertSame('meme', $raid->category);
        $this->assertSame('rara', $raid->rarity);
        $this->assertSame('Invoca 3 Espectadores 2/2.', $raid->text);

        $grefg = Card::where('slug', 'grefg')->firstOrFail();
        $this->assertSame(6, $grefg->cost);
        $this->assertSame(5, $grefg->atk);
        $this->assertSame(5, $grefg->hp);
        $this->assertSame('legendaria', $grefg->rarity);

        $jagger = Card::where('slug', 'jagger')->firstOrFail();
        $this->assertSame([10, 12, 12], [$jagger->cost, $jagger->atk, $jagger->hp]);

        $andorra = Card::where('slug', 'andorra')->firstOrFail();
        $this->assertSame('construccion', $andorra->category);
        $this->assertSame(10, $andorra->hp);
    }

    public function test_ca_p02_f01_a_c02_campos_y_restricciones(): void
    {
        $this->seed(CardSeeder::class);

        $this->assertSame(52, Card::distinct()->count('slug'));
        $this->assertSame(52, Card::distinct()->count('name'));

        $categories = ['streamer', 'youtuber', 'meme', 'construccion'];
        $rarities = ['comun', 'rara', 'epica', 'legendaria'];

        foreach (Card::all() as $card) {
            $this->assertContains($card->category, $categories);
            $this->assertContains($card->rarity, $rarities);
            $this->assertIsInt($card->cost);
            $this->assertIsBool($card->obtainable);
            $this->assertIsBool($card->is_token);
            $this->assertNull($card->image_path);

            if ($card->category === 'meme') {
                $this->assertNull($card->atk, $card->slug);
                $this->assertNull($card->hp, $card->slug);
            } else {
                $this->assertNotNull($card->atk, $card->slug);
                $this->assertNotNull($card->hp, $card->slug);
            }
        }

        $this->expectException(QueryException::class);
        Card::create([
            'slug' => 'raid', 'name' => 'Otro nombre', 'category' => 'meme', 'rarity' => 'rara',
            'cost' => 1, 'text' => '', 'obtainable' => true, 'is_token' => false,
        ]);
    }

    public function test_ca_p02_f01_a_c04_resiembra_no_duplica(): void
    {
        $this->seed(CardSeeder::class);
        Card::where('slug', 'raid')->update(['text' => 'Cambiado desde administración']);

        $this->seed(CardSeeder::class);

        $this->assertSame(52, Card::count());
        // OT-005: por defecto la siembra solo crea las que faltan.
        $this->assertSame('Cambiado desde administración', Card::where('slug', 'raid')->value('text'));

        Card::where('slug', 'raid')->delete();
        $this->seed(CardSeeder::class);
        $this->assertSame(52, Card::count());
    }

    public function test_ca_p02_f01_a_c04_siembra_completa_es_repetible(): void
    {
        $this->seed();
        $this->seed();

        $this->assertSame(52, Card::count());
        $this->assertSame(1, User::where('email', 'test@example.com')->count());
    }

    public function test_catalogo_requiere_sesion_y_lista_nombres(): void
    {
        $this->seed(CardSeeder::class);

        $this->get('/catalogo')->assertRedirect('/login');

        $this->actingAs(User::factory()->create())
            ->get('/catalogo')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Catalog/Index')
                ->has('cards', 48)
                ->has('cards.0', fn ($card) => $card->has('name')->etc()));
    }
}
