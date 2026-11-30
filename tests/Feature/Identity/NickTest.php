<?php

namespace Tests\Feature\Identity;

use App\Models\User;
use Database\Seeders\CardSeeder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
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

    private const INDEX = 'users_nick_lower_unique';

    private function insertUser(string $nick, string $email): void
    {
        DB::table('users')->insert([
            'name' => 'Jugador', 'nick' => $nick, 'email' => $email, 'password' => 'x',
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function migration(): object
    {
        return require database_path('migrations/2026_11_30_120000_unique_lower_nick.php');
    }

    public function test_ca_p01_f01_a_c02_indice_impide_nick_igual_en_minusculas(): void
    {
        $this->insertUser('Ana', 'a@example.com');

        $this->expectException(UniqueConstraintViolationException::class);

        $this->insertUser('ana', 'b@example.com');
    }

    public function test_ca_p01_f01_a_c02_migracion_falla_con_duplicados_y_no_toca_datos(): void
    {
        $migration = $this->migration();
        $migration->down();
        $this->insertUser('Ana', 'a@example.com');
        $this->insertUser('ana', 'b@example.com');

        try {
            $migration->up();
            $this->fail('La migración debía fallar con nicks duplicados.');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('ana', $e->getMessage());
            $this->assertStringContainsString('sin tocar', $e->getMessage());
        }

        $this->assertEqualsCanonicalizing(['Ana', 'ana'], DB::table('users')->pluck('nick')->all());
    }

    public function test_ca_p01_f01_a_c02_migracion_es_reversible_y_conserva_el_indice_antiguo(): void
    {
        $migration = $this->migration();

        $migration->down();
        $this->assertNotContains(self::INDEX, array_column(Schema::getIndexes('users'), 'name'));
        $this->assertContains('users_nick_unique', array_column(Schema::getIndexes('users'), 'name'));

        $migration->up();
        $this->assertContains(self::INDEX, array_column(Schema::getIndexes('users'), 'name'));
        $this->assertContains('users_nick_unique', array_column(Schema::getIndexes('users'), 'name'));
    }

    public function test_ca_p01_f01_a_c02_carrera_de_registro_da_nick_en_uso_y_no_500(): void
    {
        // Otro registro gana la carrera entre la validación y el INSERT.
        User::creating(function () {
            static $done = false;
            if (! $done) {
                $done = true;
                $this->insertUser('ana', 'otro@example.com');
            }
        });

        $this->post('/register', $this->registration(['nick' => 'Ana']))
            ->assertSessionHasErrors(['nick' => 'Ese nick ya está en uso']);

        // La fila rival se inserta dentro de la transacción del registro y se deshace con ella.
        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'ibai@example.com']);
    }

    public function test_ca_p01_f02_a_c01_carrera_de_edicion_de_perfil_da_nick_en_uso_y_no_500(): void
    {
        $this->actingAs($user = User::factory()->create(['nick' => 'libre']));

        User::updating(function () {
            static $done = false;
            if (! $done) {
                $done = true;
                $this->insertUser('ana', 'otro@example.com');
            }
        });

        $this->put('/user/profile-information', ['name' => $user->name, 'nick' => 'Ana', 'email' => $user->email])
            ->assertSessionHasErrorsIn('updateProfileInformation', ['nick' => 'Ese nick ya está en uso']);

        $this->assertSame('libre', $user->fresh()->nick);
    }

    public function test_ca_p01_f01_a_c02_carrera_de_registro_por_email_no_se_muestra_como_nick(): void
    {
        User::creating(function () {
            static $done = false;
            if (! $done) {
                $done = true;
                $this->insertUser('otro_nick', 'nick@example.com');
            }
        });

        $this->withoutExceptionHandling();
        $this->expectException(UniqueConstraintViolationException::class);

        $this->post('/register', $this->registration(['nick' => 'distinto', 'email' => 'nick@example.com']));
    }

    public function test_ca_p01_f02_a_c01_carrera_de_edicion_por_email_no_se_muestra_como_nick(): void
    {
        $this->actingAs($user = User::factory()->create(['nick' => 'libre']));

        User::updating(function () {
            static $done = false;
            if (! $done) {
                $done = true;
                $this->insertUser('otro_nick', 'nick@example.com');
            }
        });

        $this->withoutExceptionHandling();
        $this->expectException(UniqueConstraintViolationException::class);

        $this->put('/user/profile-information', ['name' => 'Nick Nick', 'nick' => 'Nuevo_nick', 'email' => 'nick@example.com']);
    }
}
