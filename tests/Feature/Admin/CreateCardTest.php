<?php

namespace Tests\Feature\Admin;

use App\Models\Card;
use App\Models\User;
use Database\Seeders\CardSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CreateCardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
    }

    private function admin(): User
    {
        $user = User::factory()->create();
        $user->forceFill(['is_admin' => true])->save();

        return $user;
    }

    /** @return array<string, mixed> */
    private function valid(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Rubius',
            'slug' => 'rubius',
            'category' => 'streamer',
            'rarity' => 'epica',
            'cost' => 5,
            'atk' => 4,
            'hp' => 6,
            'text' => 'Al entrar: roba una carta.',
        ], $overrides);
    }

    public function test_ca_p03_f01_a_c01_admin_crea_carta_valida(): void
    {
        $this->seed(CardSeeder::class);
        $admin = $this->admin();

        $this->actingAs($admin)->get('/admin/cartas/nueva')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Admin/Cards/Form'));

        $this->actingAs($admin)->post('/admin/cartas', $this->valid())
            ->assertRedirect('/admin/cartas')
            ->assertSessionHasNoErrors();

        $card = Card::where('slug', 'rubius')->firstOrFail();
        $this->assertSame(['Rubius', 'streamer', 'epica', 5, 4, 6], [
            $card->name, $card->category, $card->rarity, $card->cost, $card->atk, $card->hp,
        ]);
        $this->assertNull($card->image_path);

        $this->actingAs($admin)->get('/admin/cartas')
            ->assertInertia(fn ($page) => $page->has('cards', 53)->where('cards', fn ($cards) => $cards->contains('slug', 'rubius')));

        $this->actingAs($admin)->get('/catalogo')
            ->assertInertia(fn ($page) => $page->has('cards', 49));
    }

    public function test_ca_p03_f01_a_c01_meme_se_guarda_sin_dano_ni_vida(): void
    {
        $this->actingAs($this->admin())->post('/admin/cartas', $this->valid([
            'name' => 'Nuevo meme', 'slug' => 'nuevo-meme', 'category' => 'meme', 'atk' => 3, 'hp' => 3,
        ]))->assertSessionHasNoErrors();

        $card = Card::where('slug', 'nuevo-meme')->firstOrFail();
        $this->assertNull($card->atk);
        $this->assertNull($card->hp);
    }

    public function test_ca_p03_f01_a_c02_errores_por_campo_y_no_guarda(): void
    {
        $this->seed(CardSeeder::class);
        $admin = $this->admin();

        $casos = [
            'nombre duplicado' => [['name' => 'TheGrefg'], 'name'],
            'nombre corto' => [['name' => 'A'], 'name'],
            'nombre largo' => [['name' => str_repeat('a', 256)], 'name'],
            'slug duplicado' => [['slug' => 'grefg'], 'slug'],
            'slug con formato inválido' => [['slug' => 'Slug Raro!'], 'slug'],
            'coste 31' => [['cost' => 31], 'cost'],
            'coste negativo' => [['cost' => -1], 'cost'],
            'coste no entero' => [['cost' => 'abc'], 'cost'],
            'daño 31' => [['atk' => 31], 'atk'],
            'vida 31' => [['hp' => 31], 'hp'],
            'texto largo' => [['text' => str_repeat('x', 256)], 'text'],
            'categoría inválida' => [['category' => 'hechizo'], 'category'],
            'rareza inválida' => [['rarity' => 'pocoComun'], 'rarity'],
            'creador sin daño' => [['atk' => null], 'atk'],
        ];

        foreach ($casos as $caso => [$cambio, $campo]) {
            $antes = Card::count();

            $this->actingAs($admin)->post('/admin/cartas', $this->valid($cambio))
                ->assertSessionHasErrors($campo);

            $this->assertSame($antes, Card::count(), $caso);
        }
    }

    public function test_ca_p03_f01_a_c03_imagen_redimensionada_274x364_y_formato_rechazado(): void
    {
        $admin = $this->admin();

        foreach (['png', 'jpg', 'webp'] as $ext) {
            $slug = "con-imagen-{$ext}";
            $this->actingAs($admin)->post('/admin/cartas', $this->valid([
                'name' => "Con imagen {$ext}",
                'slug' => $slug,
                'image' => UploadedFile::fake()->image("foto.{$ext}", 600, 800),
            ]))->assertSessionHasNoErrors();

            $path = Card::where('slug', $slug)->value('image_path');
            Storage::disk('public')->assertExists($path);
            [$w, $h] = getimagesizefromstring(Storage::disk('public')->get($path));
            $this->assertSame([274, 364], [$w, $h], $ext);
        }

        // Imagen pequeña y apaisada: también acaba en 274×364.
        $this->actingAs($admin)->post('/admin/cartas', $this->valid([
            'name' => 'Pequeña', 'slug' => 'pequena', 'image' => UploadedFile::fake()->image('p.png', 100, 40),
        ]))->assertSessionHasNoErrors();
        [$w, $h] = getimagesizefromstring(Storage::disk('public')->get(Card::where('slug', 'pequena')->value('image_path')));
        $this->assertSame([274, 364], [$w, $h]);

        $rechazadas = [
            'gif' => UploadedFile::fake()->image('a.gif'),
            'pdf' => UploadedFile::fake()->create('a.pdf', 10, 'application/pdf'),
            'script con extensión png' => UploadedFile::fake()->createWithContent('a.png', '<?php echo 1;'),
            'más de 2 MB' => UploadedFile::fake()->image('grande.png')->size(2049),
        ];

        foreach ($rechazadas as $caso => $file) {
            $antes = Card::count();
            $this->actingAs($admin)->post('/admin/cartas', $this->valid([
                'name' => "Rechazada {$caso}", 'slug' => 'rechazada', 'image' => $file,
            ]))->assertSessionHasErrors('image');
            $this->assertSame($antes, Card::count(), $caso);
        }
    }

    public function test_ca_p03_f01_a_c03_exactamente_2_mb_se_acepta(): void
    {
        $this->actingAs($this->admin())->post('/admin/cartas', $this->valid([
            'image' => UploadedFile::fake()->image('limite.png', 300, 300)->size(2048),
        ]))->assertSessionHasNoErrors();
    }

    public function test_ca_p03_f01_a_c04_carta_nueva_no_obtenible(): void
    {
        $this->actingAs($this->admin())->post('/admin/cartas', $this->valid([
            'obtainable' => true, 'is_token' => true,
        ]));

        $card = Card::where('slug', 'rubius')->firstOrFail();
        $this->assertFalse($card->obtainable);
        $this->assertFalse($card->is_token);
    }

    public function test_no_admin_no_puede_crear(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/admin/cartas/nueva')->assertForbidden();
        $this->actingAs($user)->post('/admin/cartas', $this->valid())->assertForbidden();

        $this->assertSame(0, Card::count());
        $this->assertSame([], Storage::disk('public')->allFiles());
    }
}
