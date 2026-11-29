<?php

namespace Tests\Feature\Catalog;

use App\Models\Card;
use App\Models\User;
use Database\Seeders\CardSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class CatalogTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CardSeeder::class);
    }

    /** @return array<int, array<string, mixed>> */
    private function cards(): array
    {
        $cards = null;

        $this->actingAs(User::factory()->create())
            ->get('/catalogo')
            ->assertOk()
            ->assertInertia(function (AssertableInertia $page) use (&$cards) {
                $cards = $page->toArray()['props']['cards'];
            });

        return $cards;
    }

    public function test_ca_p02_f01_a_c03_invocaciones_no_obtenibles(): void
    {
        $tokens = Card::where('is_token', true)->get();

        $this->assertCount(4, $tokens);
        $this->assertSame(0, $tokens->where('obtainable', true)->count());
        $this->assertSame(
            ['espectador', 'golem', 'illojuan', 'roedor'],
            $tokens->pluck('slug')->sort()->values()->all(),
        );
    }

    public function test_ca_p02_f02_a_c01_orden_por_rareza_y_coste_sin_invocaciones(): void
    {
        $cards = $this->cards();

        $this->assertCount(48, $cards);
        $this->assertSame([], array_values(array_filter($cards, fn ($c) => $c['is_token'])));

        $rank = ['legendaria' => 0, 'epica' => 1, 'rara' => 2, 'comun' => 3];
        $pairs = array_map(fn ($c) => [$rank[$c['rarity']], $c['cost']], $cards);
        $sorted = $pairs;
        usort($sorted, fn ($a, $b) => $a <=> $b);
        $this->assertSame($sorted, $pairs);

        $this->assertSame('grefg', $cards[0]['slug']);
        $this->assertSame('jagger', $cards[4]['slug']);
        $this->assertSame('legendaria', $cards[0]['rarity']);
        $this->assertSame('comun', end($cards)['rarity']);
    }

    public function test_ca_p02_f02_a_c02_props_incluyen_campos_necesarios(): void
    {
        $bySlug = collect($this->cards())->keyBy('slug');

        foreach ($bySlug as $card) {
            foreach (['slug', 'name', 'category', 'rarity', 'cost', 'text', 'image_url'] as $field) {
                $this->assertArrayHasKey($field, $card, $card['slug']);
            }
            $this->assertNull($card['image_url']);
        }

        $meme = $bySlug['raid'];
        $this->assertNull($meme['atk']);
        $this->assertNull($meme['hp']);

        $this->assertSame([5, 5], [$bySlug['grefg']['atk'], $bySlug['grefg']['hp']]);
        $this->assertSame('construccion', $bySlug['andorra']['category']);
        $this->assertSame(10, $bySlug['andorra']['hp']);
    }

    public function test_ca_p02_f02_a_c02_imagen_subida_se_expone_como_url(): void
    {
        Card::where('slug', 'raid')->update(['image_path' => 'cards/raid.png']);

        $raid = collect($this->cards())->firstWhere('slug', 'raid');

        $this->assertStringEndsWith('/storage/cards/raid.png', $raid['image_url']);
    }
}
