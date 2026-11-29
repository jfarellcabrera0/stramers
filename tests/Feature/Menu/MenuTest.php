<?php

namespace Tests\Feature\Menu;

use App\Models\User;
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

        // El menú solo muestra una entrada si su ruta existe (route().has en Menu.vue).
        // Pendiente de integración: la comprobación visual se hace con Playwright (GAP-002).
        $this->assertStringContainsString('"catalog.index"', $routes);
        $this->assertStringContainsString('"shop.index"', $routes);
        $this->assertStringContainsString('"collection.index"', $routes);
        $this->assertStringContainsString('"decks.index"', $routes);
        $this->assertStringContainsString('"match.play"', $routes);
        foreach (['friends.index'] as $future) {
            $this->assertStringNotContainsString('"'.$future.'"', $routes);
        }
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
}
