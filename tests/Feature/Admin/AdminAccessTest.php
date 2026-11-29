<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Database\Seeders\CardSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // El registro entrega el kit inicial, que necesita el catálogo sembrado.
        $this->seed(CardSeeder::class);
    }

    private function admin(): User
    {
        $user = User::factory()->create();
        $user->forceFill(['is_admin' => true])->save();

        return $user;
    }

    public function test_ca_p01_f03_a_c01_no_admin_recibe_403_en_rutas_admin(): void
    {
        $this->seed(CardSeeder::class);

        $response = $this->actingAs(User::factory()->create())->get('/admin/cartas');

        $response->assertForbidden();
        $this->assertStringNotContainsString('Mr. Jagger', $response->getContent());
        $this->assertStringNotContainsString('Admin/Cards/Index', $response->getContent());
    }

    public function test_ca_p01_f03_a_c01_visitante_sin_sesion_va_al_login(): void
    {
        $this->get('/admin/cartas')->assertRedirect('/login');
    }

    public function test_ca_p01_f03_a_c01_admin_ve_la_lista_de_cartas(): void
    {
        $this->seed(CardSeeder::class);

        $this->actingAs($this->admin())
            ->get('/admin/cartas')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Cards/Index')
                ->has('cards', 52));
    }

    public function test_ca_p01_f03_a_c02_menu_muestra_acceso_solo_a_admin(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/menu')
            ->assertInertia(fn ($page) => $page->where('auth.user.is_admin', false));

        $this->actingAs($this->admin())
            ->get('/menu')
            ->assertInertia(fn ($page) => $page->where('auth.user.is_admin', true));
    }

    public function test_ca_p01_f03_a_c03_is_admin_no_asignable_por_peticion(): void
    {
        $this->post('/register', [
            'name' => 'Intruso',
            'nick' => 'intruso',
            'email' => 'intruso@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'is_admin' => 1,
        ]);

        $intruso = User::where('email', 'intruso@example.com')->firstOrFail();
        $this->assertFalse($intruso->is_admin);

        $this->actingAs($intruso)->put('/user/profile-information', [
            'name' => 'Intruso',
            'nick' => 'intruso',
            'email' => 'intruso@example.com',
            'is_admin' => 1,
        ]);

        $this->assertFalse($intruso->fresh()->is_admin);
        $this->actingAs($intruso)->get('/admin/cartas')->assertForbidden();
    }

    public function test_ca_p01_f03_a_c03_no_existe_ruta_web_para_conceder_el_rol(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();

        foreach (['/admin/usuarios', "/admin/usuarios/{$other->id}", '/admin/roles', '/admin/admins'] as $url) {
            foreach (['post', 'put', 'patch'] as $verb) {
                $this->actingAs($user)->{$verb}($url, ['is_admin' => 1])->assertStatus(404);
            }
        }

        $this->assertFalse($other->fresh()->is_admin);
        $this->assertNotContains('is_admin', (new User)->getFillable());
    }

    public function test_comando_stramers_admin_concede_rol(): void
    {
        $user = User::factory()->create(['email' => 'jefe@example.com']);

        $this->artisan('stramers:admin', ['email' => 'jefe@example.com'])->assertSuccessful();

        $this->assertTrue($user->fresh()->is_admin);
    }

    public function test_comando_stramers_admin_falla_si_el_email_no_existe(): void
    {
        $this->artisan('stramers:admin', ['email' => 'nadie@example.com'])->assertFailed();
    }
}
