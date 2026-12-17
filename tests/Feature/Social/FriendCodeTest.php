<?php

namespace Tests\Feature\Social;

use App\Models\FriendRequest;
use App\Models\User;
use App\Services\FriendCodes;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

/** Añadir amigos por código (GAP-095): `ST-` y 4 caracteres, único por jugador. */
class FriendCodeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        RateLimiter::clear('friend-requests');
    }

    public function test_ca_p09_f01_a_c10_cada_jugador_recibe_un_codigo_con_el_formato_configurado(): void
    {
        $users = User::factory()->count(5)->create();

        foreach ($users as $user) {
            $this->assertMatchesRegularExpression('/^ST-[A-Z0-9]{4}$/', $user->fresh()->friend_code);
        }
        $this->assertCount(5, $users->pluck('friend_code')->unique());
    }

    public function test_ca_p09_f01_a_c10_el_formato_sale_de_la_configuracion(): void
    {
        config(['stramers.friend_code.prefix' => 'XX-', 'stramers.friend_code.length' => 6]);

        $user = User::factory()->create();

        $this->assertMatchesRegularExpression('/^XX-[A-Z0-9]{6}$/', $user->fresh()->friend_code);
    }

    public function test_ca_p09_f01_a_c10_el_generador_reintenta_si_el_codigo_ya_existe(): void
    {
        $taken = User::factory()->create();

        config(['stramers.friend_code.length' => 1]);
        $taken->forceFill(['friend_code' => 'ST-A'])->save();

        // Con 1 carácter hay solo 36 combinaciones: ninguno de los generados puede repetir uno en uso.
        foreach (range(1, 40) as $i) {
            $this->assertNotSame($taken->friend_code, app(FriendCodes::class)->generate());
        }
    }

    public function test_ca_p09_f01_a_c11_solicitud_por_codigo_sin_distinguir_mayusculas(): void
    {
        $ana = User::factory()->create();
        $luis = User::factory()->create();

        $this->actingAs($ana)
            ->post('/amigos/solicitudes', ['code' => strtolower($luis->friend_code)])
            ->assertSessionHasNoErrors()
            ->assertRedirect('/amigos');

        $request = FriendRequest::sole();
        $this->assertSame([$ana->id, $luis->id], [$request->sender_id, $request->recipient_id]);
    }

    public function test_ca_p09_f01_a_c11_codigo_inexistente_da_error_en_el_campo_code(): void
    {
        $ana = User::factory()->create();

        $this->actingAs($ana)->post('/amigos/solicitudes', ['code' => 'ST-ZZZZ'])
            ->assertSessionHasErrors(['code' => 'No existe ningún jugador con ese código']);
        $this->assertSame(0, FriendRequest::count());
    }

    public function test_ca_p09_f01_a_c11_no_puedes_anadirte_a_ti_mismo_por_codigo(): void
    {
        $ana = User::factory()->create();

        $this->actingAs($ana)->post('/amigos/solicitudes', ['code' => $ana->friend_code])
            ->assertSessionHasErrors(['code' => 'No puedes enviarte una solicitud a ti mismo']);
    }

    public function test_ca_p09_f01_a_c11_hace_falta_nick_o_codigo(): void
    {
        $ana = User::factory()->create();

        $this->actingAs($ana)->post('/amigos/solicitudes', [])->assertSessionHasErrors('nick');
    }

    public function test_ca_p09_f01_a_c12_la_pantalla_de_amigos_muestra_el_codigo_propio(): void
    {
        $ana = User::factory()->create();

        $this->actingAs($ana)->get('/amigos')
            ->assertInertia(fn ($page) => $page->where('friendCode', $ana->friend_code));
    }
}
