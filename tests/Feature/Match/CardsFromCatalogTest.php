<?php

namespace Tests\Feature\Match;

use App\Models\Card;
use App\Models\GameMatch;
use App\Models\User;
use App\Services\StarterKit;
use Database\Seeders\CardSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Tests\TestCase;

class CardsFromCatalogTest extends TestCase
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
        app(StarterKit::class)->grant($user);

        return $user;
    }

    private function admin(): User
    {
        $user = $this->player();
        $user->forceFill(['is_admin' => true])->save();

        return $user;
    }

    /** @return Collection<string, array<string, mixed>> cartas de la instantánea de la partida nueva, por slug */
    private function props(User $user): Collection
    {
        GameMatch::where('user_id', $user->id)->update(['status' => 'abandoned']); // OT-007: una sola partida en curso por jugador
        $this->actingAs($user->fresh())->post('/partidas')->assertRedirect();

        return collect(GameMatch::latest('id')->firstOrFail()->catalog_snapshot)->keyBy('slug');
    }

    public function test_ca_p08_f01_a_c05_props_de_partida_salen_de_la_bd(): void
    {
        $cards = $this->props($this->player());

        $this->assertCount(Card::count(), $cards);
        foreach (Card::all() as $card) {
            $prop = $cards[$card->slug];
            $this->assertSame(
                [$card->name, $card->category, $card->rarity, $card->cost, $card->atk, $card->hp, $card->text, $card->is_token],
                [$prop['name'], $prop['category'], $prop['rarity'], $prop['cost'], $prop['atk'], $prop['hp'], $prop['text'], $prop['is_token']],
                $card->slug,
            );
        }
    }

    public function test_ca_p08_f01_a_c05_un_cambio_de_estadisticas_en_la_bd_llega_a_la_siguiente_partida(): void
    {
        $user = $this->player();
        $antes = $this->props($user)['grefg'];

        Card::where('slug', 'grefg')->update(['cost' => 3, 'atk' => 9, 'hp' => 8, 'rarity' => 'epica', 'text' => 'Récord rebajado']);
        $despues = $this->props($user)['grefg'];

        $this->assertSame([6, 5, 5, 'legendaria'], [$antes['cost'], $antes['atk'], $antes['hp'], $antes['rarity']]);
        $this->assertSame([3, 9, 8, 'epica', 'Récord rebajado'], [$despues['cost'], $despues['atk'], $despues['hp'], $despues['rarity'], $despues['text']]);
    }

    public function test_ca_p08_f01_a_c05_una_carta_creada_por_un_administrador_llega_a_la_partida(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post('/admin/cartas', [
            'name' => 'Rubius', 'slug' => 'rubius', 'category' => 'streamer', 'rarity' => 'epica',
            'cost' => 5, 'atk' => 4, 'hp' => 6, 'text' => 'Al entrar: roba una carta.',
        ])->assertSessionHasNoErrors();

        $rubius = $this->props($admin)['rubius'];

        $this->assertSame(['Rubius', 'streamer', 'epica', 5, 4, 6, 'Al entrar: roba una carta.', false], [
            $rubius['name'], $rubius['category'], $rubius['rarity'], $rubius['cost'], $rubius['atk'], $rubius['hp'], $rubius['text'], $rubius['is_token'],
        ]);
    }

    public function test_ca_p08_f01_a_c05_las_invocaciones_van_en_las_props_para_que_el_motor_las_invoque(): void
    {
        $cards = $this->props($this->player());

        foreach (['illojuan', 'golem', 'roedor', 'espectador'] as $slug) {
            $this->assertTrue($cards[$slug]['is_token'], $slug);
        }
    }

    public function test_ca_p08_f01_a_c05_ningun_fichero_php_ni_blade_define_estadisticas_de_cartas(): void
    {
        // Las estadísticas viven en la base de datos; la única copia en el repositorio es la fuente de la siembra.
        $offenders = [];
        foreach (['app', 'resources/views', 'routes'] as $dir) {
            foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(base_path($dir))) as $file) {
                if ($file->isFile() && preg_match('/\.(php|blade\.php)$/', $file->getFilename())
                    && preg_match_all('/[\'"]atk[\'"]\s*=>\s*\d+/', file_get_contents($file->getPathname())) >= 3) {
                    $offenders[] = $file->getPathname();
                }
            }
        }

        $this->assertSame([], $offenders);
    }
}
