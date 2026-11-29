<?php

namespace Tests\Feature\Identity;

use App\Models\User;
use Database\Seeders\CardSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NickTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // El registro entrega el kit inicial, que necesita el catálogo sembrado.
        $this->seed(CardSeeder::class);
    }

    /** @return array<string, mixed> */
    private function registration(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Ibai Llanos',
            'nick' => 'ibai',
            'email' => 'ibai@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ], $overrides);
    }

    public function test_ca_p01_f01_a_c01_registro_con_nick_entra_al_menu(): void
    {
        $this->post('/register', $this->registration())->assertRedirect('/menu');

        $this->assertAuthenticated();
        $this->assertSame('ibai', User::where('email', 'ibai@example.com')->value('nick'));

        $this->get('/menu')->assertInertia(fn ($page) => $page
            ->component('Menu')
            ->where('auth.user.nick', 'ibai'));
    }

    public function test_ca_p01_f01_a_c02_nick_duplicado_sin_distinguir_mayusculas_rechazado(): void
    {
        User::factory()->create(['nick' => 'Ibai_TV']);

        $this->post('/register', $this->registration(['nick' => 'ibai_tv']))
            ->assertSessionHasErrors(['nick' => 'Ese nick ya está en uso']);

        $this->assertGuest();
        $this->assertSame(1, User::count());
    }

    public function test_ca_p01_f01_a_c03_formato_de_nick_invalido_rechazado(): void
    {
        $casos = [
            'corto' => 'ab',
            'largo' => str_repeat('a', 21),
            'con símbolos' => 'nick-raro!',
        ];

        foreach ($casos as $caso => $nick) {
            $this->post('/register', $this->registration(['nick' => $nick]))
                ->assertSessionHasErrors('nick');

            $this->assertSame(
                'El nick debe tener de 3 a 20 caracteres: letras, números y guion bajo',
                session('errors')->first('nick'),
                $caso,
            );
            $this->assertGuest();
            $this->assertSame(0, User::count(), $caso);
        }
    }

    public function test_ca_p01_f01_a_c03_nick_es_obligatorio(): void
    {
        $this->post('/register', $this->registration(['nick' => '']))->assertSessionHasErrors('nick');
        $this->assertSame(0, User::count());
    }

    public function test_ca_p01_f02_a_c01_cambiar_nick_en_perfil(): void
    {
        $this->actingAs($user = User::factory()->create(['nick' => 'viejo_nick']));

        $this->put('/user/profile-information', [
            'name' => $user->name,
            'nick' => 'Nuevo_Nick',
            'email' => $user->email,
        ])->assertSessionHasNoErrors();

        $this->assertSame('Nuevo_Nick', $user->fresh()->nick);

        $this->get('/menu')->assertInertia(fn ($page) => $page->where('auth.user.nick', 'Nuevo_Nick'));
    }

    public function test_ca_p01_f02_a_c01_conservar_el_propio_nick_no_cuenta_como_duplicado(): void
    {
        $this->actingAs($user = User::factory()->create(['nick' => 'Mi_Nick']));

        $this->put('/user/profile-information', [
            'name' => 'Otro nombre',
            'nick' => 'mi_nick',
            'email' => $user->email,
        ])->assertSessionHasNoErrors();

        $this->assertSame('mi_nick', $user->fresh()->nick);
    }

    public function test_ca_p01_f02_a_c01_perfil_rechaza_nick_de_otro_jugador_o_invalido(): void
    {
        User::factory()->create(['nick' => 'ocupado']);
        $this->actingAs($user = User::factory()->create(['nick' => 'libre']));

        $this->put('/user/profile-information', ['name' => $user->name, 'nick' => 'OCUPADO', 'email' => $user->email])
            ->assertSessionHasErrorsIn('updateProfileInformation', ['nick' => 'Ese nick ya está en uso']);

        $this->put('/user/profile-information', ['name' => $user->name, 'nick' => 'x', 'email' => $user->email])
            ->assertSessionHasErrorsIn('updateProfileInformation', 'nick');

        $this->assertSame('libre', $user->fresh()->nick);
    }
}
