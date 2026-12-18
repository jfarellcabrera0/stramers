<?php

namespace Tests\Feature\Menu;

use App\Models\Card;
use App\Models\GameMatch;
use App\Models\User;
use Database\Seeders\CardSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MenuTest extends TestCase
{
    use RefreshDatabase;

    public function test_ca_p07_f01_a_c01_login_redirige_a_menu_y_muestra_nick(): void
    {
        $user = User::factory()->create(['name' => 'Ibai Llanos']);

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect('/menu');

        $this->get('/menu')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Menu')
                ->where('auth.user.name', 'Ibai Llanos'));
    }

    public function test_ca_p20_f01_a_c02_inicio_sin_vd_por_dificultad_y_perfil_con_ellas(): void
    {
        $user = User::factory()->create(['nick' => 'ana_win']);
        foreach ([['easy', 'win'], ['easy', 'lose'], ['hard', 'win']] as $i => [$difficulty, $result]) {
            GameMatch::forceCreate([
                'user_id' => $user->id, 'result' => $result, 'turns' => 5, 'seed' => 700 + $i,
                'status' => 'finished', 'difficulty' => $difficulty, 'last_response' => json_encode(['result' => 'x']),
            ]);
        }

        // Inicio ya no lleva las V/D por dificultad...
        $this->actingAs($user)->get('/menu')->assertOk()->assertInertia(fn ($page) => $page
            ->component('Menu')
            ->missing('recordByDifficulty'));

        // ...y «Mi perfil» sí las lleva.
        $this->actingAs($user)->get('/jugadores/ana_win')->assertOk()->assertInertia(fn ($page) => $page
            ->component('Profile/Public')
            ->where('profile.own', true)
            ->where('profile.record.easy', ['wins' => 1, 'losses' => 1])
            ->where('profile.record.hard', ['wins' => 1, 'losses' => 0]));
    }

    public function test_ca_p07_f01_a_c01_dashboard_de_jetstream_lleva_al_menu(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/dashboard')
            ->assertRedirect('/menu');
    }

    public function test_ca_p07_f01_a_c02_no_muestra_accesos_sin_ruta(): void
    {
        $user = User::factory()->create();

        $routes = $this->actingAs($user)->get('/menu')->getContent();

        // Las rutas de los accesos viajan en Ziggy; Inicio ya no los pinta, pero siguen existiendo para la barra y «Más».
        // Pendiente de integración: la comprobación visual se hace con Playwright (GAP-002).
        $this->assertStringContainsString('"catalog.index"', $routes);
        $this->assertStringContainsString('"shop.index"', $routes);
        $this->assertStringContainsString('"collection.index"', $routes);
        $this->assertStringContainsString('"decks.index"', $routes);
        $this->assertStringContainsString('"match.store"', $routes);
        $this->assertStringContainsString('"friends.index"', $routes);
    }

    public function test_ca_p01_f01_a_c04_cerrar_sesion_vuelve_a_bienvenida(): void
    {
        $this->actingAs(User::factory()->create());

        $this->post('/logout')->assertRedirect('/');

        $this->assertGuest();
        $this->get('/')->assertOk()->assertInertia(fn ($page) => $page->component('Welcome'));
    }

    public function test_ca_p01_f02_a_c02_rutas_del_juego_redirigen_a_login(): void
    {
        foreach (['/menu', '/catalogo'] as $url) {
            $this->get($url)->assertRedirect('/login');
        }
    }

    public function test_v06_55_inicio_recibe_solo_las_expansiones_con_cartas_en_el_catalogo(): void
    {
        $user = User::factory()->create();

        // Sin cartas en el catálogo no se anuncia ninguna expansión.
        Card::query()->delete();
        $this->actingAs($user)->get('/menu')->assertInertia(fn ($page) => $page->where('catalogExpansions', []));

        // Con cartas, solo la base (Directo): Glitch, Maratón y Subs no tienen cartas.
        $this->seed(CardSeeder::class);
        $this->actingAs($user)->get('/menu')->assertInertia(fn ($page) => $page->where('catalogExpansions', ['directo']));
    }
}
