<?php

namespace Tests\Feature\Admin;

use App\Models\Card;
use App\Models\Deck;
use App\Models\User;
use App\Services\StarterKit;
use Database\Seeders\CardSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class UpdateCardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->seed(CardSeeder::class);
    }

    private function admin(): User
    {
        $user = User::factory()->create();
        $user->forceFill(['is_admin' => true])->save();

        return $user;
    }

    /** @return array<string, mixed> los valores actuales de la carta, con cambios */
    private function form(Card $card, array $changes = []): array
    {
        return array_merge([
            'name' => $card->name,
            'category' => $card->category,
            'rarity' => $card->rarity,
            'cost' => $card->cost,
            'atk' => $card->atk,
            'hp' => $card->hp,
            'text' => $card->text,
        ], $changes);
    }

    private function card(string $slug = 'raid'): Card
    {
        return Card::where('slug', $slug)->firstOrFail();
    }

    public function test_ca_p03_f02_a_c01_editar_actualiza_catalogo(): void
    {
        $admin = $this->admin();
        $card = $this->card('grefg');

        $this->actingAs($admin)->get("/admin/cartas/{$card->id}/editar")
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Cards/Form')
                ->where('card.slug', 'grefg')
                ->where('card.name', 'TheGrefg')
                ->where('card.cost', 6));

        $this->actingAs($admin)->put("/admin/cartas/{$card->id}", $this->form($card, [
            'name' => 'TheGrefg Reloaded', 'rarity' => 'epica', 'cost' => 5, 'atk' => 6, 'hp' => 7, 'text' => 'Récord rebajado.',
        ]))->assertRedirect('/admin/cartas')->assertSessionHasNoErrors();

        $card->refresh();
        $this->assertSame(['TheGrefg Reloaded', 'epica', 5, 6, 7, 'Récord rebajado.'], [$card->name, $card->rarity, $card->cost, $card->atk, $card->hp, $card->text]);

        // El catálogo de los jugadores muestra los valores nuevos.
        $this->actingAs(User::factory()->create())->get('/catalogo')
            ->assertInertia(function ($page) {
                $grefg = collect($page->toArray()['props']['cards'])->firstWhere('slug', 'grefg');
                $this->assertSame(['TheGrefg Reloaded', 'epica', 5, 6, 7], [$grefg['name'], $grefg['rarity'], $grefg['cost'], $grefg['atk'], $grefg['hp']]);
            });
    }

    public function test_ca_p03_f02_a_c01_un_meme_editado_se_guarda_sin_dano_ni_vida(): void
    {
        $card = $this->card('raid');

        $this->actingAs($this->admin())->put("/admin/cartas/{$card->id}", $this->form($card, ['atk' => 5, 'hp' => 5, 'cost' => 3]))
            ->assertSessionHasNoErrors();

        $card->refresh();
        $this->assertSame(3, $card->cost);
        $this->assertNull($card->atk);
        $this->assertNull($card->hp);
    }

    public function test_ca_p03_f02_a_c01_cambiar_de_categoria_a_creador_exige_dano_y_vida(): void
    {
        $card = $this->card('raid'); // meme

        $this->actingAs($this->admin())->put("/admin/cartas/{$card->id}", $this->form($card, ['category' => 'streamer', 'atk' => null, 'hp' => null]))
            ->assertSessionHasErrors(['atk', 'hp']);

        $this->actingAs($this->admin())->put("/admin/cartas/{$card->id}", $this->form($card, ['category' => 'streamer', 'atk' => 2, 'hp' => 3]))
            ->assertSessionHasNoErrors();
        $this->assertSame(['streamer', 2, 3], [$card->fresh()->category, $card->fresh()->atk, $card->fresh()->hp]);
    }

    public function test_ca_p03_f02_a_c02_nombre_unico_salvo_ella_misma(): void
    {
        $admin = $this->admin();
        $card = $this->card('raid');

        // El nombre de otra carta: error y no se guarda.
        $this->actingAs($admin)->put("/admin/cartas/{$card->id}", $this->form($card, ['name' => 'TheGrefg']))
            ->assertSessionHasErrors('name');
        $this->assertSame('Raid', $card->fresh()->name);

        // Conservar el propio nombre no cuenta como duplicado.
        $this->actingAs($admin)->put("/admin/cartas/{$card->id}", $this->form($card, ['text' => 'Otro texto']))
            ->assertSessionHasNoErrors();
        $this->assertSame('Otro texto', $card->fresh()->text);
    }

    public function test_ca_p03_f02_a_c02_mismas_validaciones_y_unicidad_excepto_propia(): void
    {
        $admin = $this->admin();
        $card = $this->card('raid');
        $casos = [
            'nombre corto' => [['name' => 'A'], 'name'],
            'nombre largo' => [['name' => str_repeat('a', 256)], 'name'],
            'coste 31' => [['cost' => 31], 'cost'],
            'coste negativo' => [['cost' => -1], 'cost'],
            'coste no entero' => [['cost' => 'abc'], 'cost'],
            'texto largo' => [['text' => str_repeat('x', 256)], 'text'],
            'categoría inválida' => [['category' => 'hechizo'], 'category'],
            'rareza inválida' => [['rarity' => 'pocoComun'], 'rarity'],
        ];

        foreach ($casos as $caso => [$cambio, $campo]) {
            $this->actingAs($admin)->put("/admin/cartas/{$card->id}", $this->form($card, $cambio))->assertSessionHasErrors($campo);
            $this->assertSame('Raid', $card->fresh()->name, $caso);
            $this->assertSame(4, $card->fresh()->cost, $caso);
        }

        $creador = $this->card('grefg');
        foreach (['atk' => 31, 'hp' => 31] as $campo => $valor) {
            $this->actingAs($admin)->put("/admin/cartas/{$creador->id}", $this->form($creador, [$campo => $valor]))->assertSessionHasErrors($campo);
        }
        $this->assertSame([5, 5], [$creador->fresh()->atk, $creador->fresh()->hp]);
    }

    public function test_ca_p03_f02_a_c03_reemplazar_imagen_borra_anterior(): void
    {
        $admin = $this->admin();
        $card = $this->card('raid');

        $this->actingAs($admin)->put("/admin/cartas/{$card->id}", $this->form($card, ['image' => UploadedFile::fake()->image('a.png', 600, 800)]))
            ->assertSessionHasNoErrors();
        $primera = $card->fresh()->image_path;
        Storage::disk('public')->assertExists($primera);

        $this->actingAs($admin)->put("/admin/cartas/{$card->id}", $this->form($card, ['image' => UploadedFile::fake()->image('b.jpg', 500, 500)]))
            ->assertSessionHasNoErrors();
        $segunda = $card->fresh()->image_path;

        $this->assertNotSame($primera, $segunda);
        Storage::disk('public')->assertMissing($primera);
        Storage::disk('public')->assertExists($segunda);
        [$w, $h] = getimagesizefromstring(Storage::disk('public')->get($segunda));
        $this->assertSame([274, 364], [$w, $h]);
        $this->assertCount(1, Storage::disk('public')->allFiles(), 'No quedan imágenes huérfanas');
    }

    public function test_ca_p03_f02_a_c03_editar_sin_imagen_conserva_la_actual(): void
    {
        $admin = $this->admin();
        $card = $this->card('raid');
        $this->actingAs($admin)->put("/admin/cartas/{$card->id}", $this->form($card, ['image' => UploadedFile::fake()->image('a.png', 300, 300)]));
        $path = $card->fresh()->image_path;

        $this->actingAs($admin)->put("/admin/cartas/{$card->id}", $this->form($card, ['cost' => 2]))->assertSessionHasNoErrors();

        $this->assertSame($path, $card->fresh()->image_path);
        Storage::disk('public')->assertExists($path);
    }

    public function test_ca_p03_f02_a_c03_una_imagen_invalida_no_borra_la_anterior(): void
    {
        $admin = $this->admin();
        $card = $this->card('raid');
        $this->actingAs($admin)->put("/admin/cartas/{$card->id}", $this->form($card, ['image' => UploadedFile::fake()->image('a.png', 300, 300)]));
        $path = $card->fresh()->image_path;

        foreach ([UploadedFile::fake()->image('a.gif'), UploadedFile::fake()->image('grande.png')->size(2049)] as $mala) {
            $this->actingAs($admin)->put("/admin/cartas/{$card->id}", $this->form($card, ['image' => $mala]))->assertSessionHasErrors('image');
        }

        $this->assertSame($path, $card->fresh()->image_path);
        Storage::disk('public')->assertExists($path);
    }

    public function test_ca_p03_f02_a_c04_colecciones_y_mazos_conservan_carta(): void
    {
        $user = User::factory()->create();
        app(StarterKit::class)->grant($user);
        $card = $this->card('horcus'); // del kit: en la colección y en el mazo de inicio
        $deck = Deck::where('user_id', $user->id)->sole();
        $this->assertTrue($user->cards()->where('cards.id', $card->id)->exists());
        $this->assertTrue($deck->cards()->where('cards.id', $card->id)->exists());

        $this->actingAs($this->admin())->put("/admin/cartas/{$card->id}", $this->form($card, [
            'name' => 'Horcus rebalanceado', 'category' => 'youtuber', 'rarity' => 'epica', 'cost' => 5, 'atk' => 4, 'hp' => 4,
        ]))->assertSessionHasNoErrors();

        $this->assertTrue($user->cards()->where('cards.id', $card->id)->exists(), 'Sigue en la colección');
        $this->assertTrue($deck->cards()->where('cards.id', $card->id)->exists(), 'Sigue en el mazo');
        $this->assertSame(20, $deck->cards()->count());
        $this->assertSame('Horcus rebalanceado', $deck->cards()->where('cards.id', $card->id)->value('name'));
    }

    public function test_slug_no_editable(): void
    {
        $admin = $this->admin();
        $card = $this->card('raid');

        $this->actingAs($admin)->get("/admin/cartas/{$card->id}/editar")->assertInertia(fn ($page) => $page->where('card.slug', 'raid'));

        // Se ignora aunque sea inválido o duplicado: no da error y no cambia.
        foreach (['otro-slug', 'grefg', 'Slug Raro!', ''] as $slug) {
            $this->actingAs($admin)->put("/admin/cartas/{$card->id}", $this->form($card, ['slug' => $slug, 'cost' => 2]))
                ->assertSessionHasNoErrors();
            $this->assertSame('raid', $card->fresh()->slug);
        }
    }

    public function test_ca_p03_f02_a_c01_marcar_una_carta_como_obtenible(): void
    {
        $admin = $this->admin();
        $nueva = Card::create([
            'slug' => 'rubius', 'name' => 'Rubius', 'category' => 'streamer', 'rarity' => 'epica', 'cost' => 5,
            'atk' => 4, 'hp' => 6, 'text' => '', 'obtainable' => false, 'is_token' => false,
        ]);

        $this->actingAs($admin)->put("/admin/cartas/{$nueva->id}", $this->form($nueva, ['obtainable' => true]))->assertSessionHasNoErrors();
        $this->assertTrue($nueva->fresh()->obtainable);

        $this->actingAs($admin)->put("/admin/cartas/{$nueva->id}", $this->form($nueva, ['obtainable' => false]))->assertSessionHasNoErrors();
        $this->assertFalse($nueva->fresh()->obtainable);
    }

    public function test_ca_p02_f01_a_c03_una_invocacion_nunca_es_obtenible(): void
    {
        $illo = $this->card('illojuan');

        $this->actingAs($this->admin())->put("/admin/cartas/{$illo->id}", $this->form($illo, ['obtainable' => true, 'is_token' => false, 'cost' => 0]))
            ->assertSessionHasNoErrors();

        $illo->refresh();
        $this->assertFalse($illo->obtainable);
        $this->assertTrue($illo->is_token);
    }

    public function test_ca_p08_f01_a_c05_editar_una_carta_desde_administracion_cambia_la_siguiente_partida(): void
    {
        $admin = $this->admin();
        app(StarterKit::class)->grant($admin);
        $raid = $this->card('raid');

        $this->actingAs($admin)->put("/admin/cartas/{$raid->id}", $this->form($raid, ['cost' => 7, 'text' => 'Texto editado en administración']))
            ->assertSessionHasNoErrors();

        $this->actingAs($admin->fresh())->get('/partida')->assertInertia(function ($page) {
            $prop = collect($page->toArray()['props']['cards'])->firstWhere('slug', 'raid');
            $this->assertSame([7, 'Texto editado en administración'], [$prop['cost'], $prop['text']]);
        });
    }

    public function test_no_admin_no_puede_editar(): void
    {
        $card = $this->card('raid');
        $user = User::factory()->create();

        $this->actingAs($user)->get("/admin/cartas/{$card->id}/editar")->assertForbidden();
        $this->actingAs($user)->put("/admin/cartas/{$card->id}", $this->form($card, ['cost' => 1]))->assertForbidden();
        $this->assertSame(4, $card->fresh()->cost);
    }

    public function test_sin_sesion_va_al_login_y_una_carta_inexistente_da_404(): void
    {
        $card = $this->card('raid');

        $this->get("/admin/cartas/{$card->id}/editar")->assertRedirect('/login');
        $this->put("/admin/cartas/{$card->id}", [])->assertRedirect('/login');
        $this->actingAs($this->admin())->get('/admin/cartas/999999/editar')->assertNotFound();
    }
}
