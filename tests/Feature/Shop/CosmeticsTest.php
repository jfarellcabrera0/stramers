<?php

namespace Tests\Feature\Shop;

use App\Enums\CoinReason;
use App\Models\CoinTransaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** v0.6/46: sin AC en la spec (GAP-095); los criterios son locales a la unidad. */
class CosmeticsTest extends TestCase
{
    use RefreshDatabase;

    private function player(int $coins = 1000, int $level = 1): User
    {
        $user = User::factory()->create();
        $user->forceFill(['coins' => $coins, 'level' => $level])->save();

        return $user;
    }

    public function test_v06_46_configurable_catalogo_en_config_con_precios_de_ejemplo(): void
    {
        $items = config('stramers.cosmetics');
        $this->assertSame(['avatar', 'card_back', 'frame'], collect($items)->pluck('kind')->unique()->sort()->values()->all());
        $this->assertEqualsCanonicalizing([250, 400, 600], collect($items)->pluck('price')->filter()->unique()->values()->all());
        $this->assertTrue(collect($items)->contains(fn ($i) => ($i['unlock_level'] ?? null) !== null));
    }

    public function test_v06_46_la_tienda_lista_cosmeticos_con_su_estado(): void
    {
        $user = $this->player(300, 1);
        $page = $this->actingAs($user)->get('/tienda')->assertOk()->viewData('page')['props'];

        $byState = collect($page['cosmetics'])->groupBy('state');
        $this->assertTrue($byState->has('buyable'));
        $this->assertTrue($byState->has('locked'));
        $this->assertSame(['card_back', 'frame', 'avatar'], array_values(array_unique(array_column($page['cosmetics'], 'kind'))));
    }

    public function test_v06_46_comprar_descuenta_con_wallet_y_deja_movimiento(): void
    {
        $user = $this->player(1000);
        $this->actingAs($user)->post('/tienda/cosmeticos/reverso-nocturno/comprar')->assertRedirect();

        $this->assertSame(600, $user->fresh()->coins);
        $tx = CoinTransaction::where('user_id', $user->id)->latest('id')->first();
        $this->assertSame(CoinReason::CosmeticPurchase, $tx->reason);
        $this->assertSame(-400, $tx->amount);
        $this->assertDatabaseHas('cosmetic_user', ['user_id' => $user->id, 'cosmetic' => 'reverso-nocturno']);
    }

    public function test_v06_46_sin_monedas_no_compra_ni_cobra(): void
    {
        $user = $this->player(100);
        $this->actingAs($user)->post('/tienda/cosmeticos/reverso-nocturno/comprar')->assertSessionHasErrors('cosmetic');

        $this->assertSame(100, $user->fresh()->coins);
        $this->assertDatabaseMissing('cosmetic_user', ['user_id' => $user->id]);
    }

    public function test_v06_46_no_se_cobra_dos_veces(): void
    {
        $user = $this->player(1000);
        $this->actingAs($user)->post('/tienda/cosmeticos/reverso-nocturno/comprar');
        $this->actingAs($user)->post('/tienda/cosmeticos/reverso-nocturno/comprar')->assertSessionHasErrors('cosmetic');

        $this->assertSame(600, $user->fresh()->coins);
    }

    public function test_v06_46_bloqueado_por_nivel_no_se_compra_hasta_alcanzarlo(): void
    {
        $low = $this->player(5000, 1);
        $this->actingAs($low)->post('/tienda/cosmeticos/reverso-clasico/comprar')->assertSessionHasErrors('cosmetic');
        $this->actingAs($low)->post('/tienda/cosmeticos/reverso-clasico/equipar')->assertSessionHasErrors('cosmetic');
        $this->assertSame(5000, $low->fresh()->coins);

        // Al llegar al nivel se equipa gratis.
        $high = $this->player(0, 12);
        $this->actingAs($high)->post('/tienda/cosmeticos/reverso-clasico/equipar')->assertRedirect();
        $this->assertDatabaseHas('cosmetic_user', ['user_id' => $high->id, 'cosmetic' => 'reverso-clasico', 'equipped' => true]);
        $this->assertSame(0, CoinTransaction::where('user_id', $high->id)->where('reason', CoinReason::CosmeticPurchase)->count());
    }

    public function test_v06_46_equipar_uno_por_tipo_y_solo_si_es_tuyo(): void
    {
        $user = $this->player(2000);
        $this->actingAs($user);
        $this->post('/tienda/cosmeticos/reverso-nocturno/equipar')->assertSessionHasErrors('cosmetic');

        $this->post('/tienda/cosmeticos/reverso-nocturno/comprar');
        $this->post('/tienda/cosmeticos/reverso-glitch/comprar');
        $this->post('/tienda/cosmeticos/reverso-nocturno/equipar')->assertRedirect();
        $this->post('/tienda/cosmeticos/reverso-glitch/equipar')->assertRedirect();

        $equipped = \DB::table('cosmetic_user')->where('user_id', $user->id)->where('equipped', true)->pluck('cosmetic')->all();
        $this->assertSame(['reverso-glitch'], $equipped);
    }

    public function test_v06_46_desconocido_da_404_y_exige_sesion(): void
    {
        $user = $this->player();
        $this->actingAs($user)->post('/tienda/cosmeticos/no-existe/comprar')->assertNotFound();
    }

    public function test_v06_46_sin_sesion_redirige_al_login(): void
    {
        $this->post('/tienda/cosmeticos/reverso-nocturno/comprar')->assertRedirect('/login');
    }

    public function test_v06_46_el_equipo_aparece_en_el_perfil_publico(): void
    {
        $user = $this->player(2000);
        $this->actingAs($user)->post('/tienda/cosmeticos/avatar-llamas/comprar');
        $this->post('/tienda/cosmeticos/avatar-llamas/equipar');

        $profile = $this->get('/jugadores/'.$user->nick)->assertOk()->viewData('page')['props']['profile'];
        $this->assertSame('avatar-llamas', $profile['equipped']['avatar']);
    }
}
