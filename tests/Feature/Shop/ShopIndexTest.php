<?php

namespace Tests\Feature\Shop;

use App\Enums\CoinReason;
use App\Enums\PackType;
use App\Models\User;
use App\Services\Wallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShopIndexTest extends TestCase
{
    use RefreshDatabase;

    private function playerWith(int $coins): User
    {
        $user = User::factory()->create();
        if ($coins > 0) {
            app(Wallet::class)->credit($user, $coins, CoinReason::StartingBalance);
        }

        return $user->fresh();
    }

    public function test_ca_p05_f01_a_c01_tienda_lista_sobres_precio_rarezas_y_saldo(): void
    {
        $this->actingAs($this->playerWith(2000))
            ->get('/tienda')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Shop/Index')
                ->where('coins', 2000)
                ->has('packs', 3)
                ->where('packs.0.type', 'normal')
                ->where('packs.0.name', 'Normal')
                ->where('packs.0.price', 1000)
                ->where('packs.0.rarities', ['comun', 'rara'])
                ->where('packs.1.type', 'super')
                ->where('packs.1.name', 'Súper')
                ->where('packs.1.price', 2500)
                ->where('packs.1.rarities', ['comun', 'rara', 'epica'])
                ->where('packs.2.type', 'mega')
                ->where('packs.2.name', 'Mega')
                ->where('packs.2.price', 5000)
                ->where('packs.2.rarities', ['rara', 'epica', 'legendaria']));
    }

    public function test_ca_p05_f01_a_c01_los_precios_salen_de_la_configuracion(): void
    {
        config(['stramers.packs.normal.price' => 777]);

        $this->assertSame(777, PackType::Normal->price());

        $this->actingAs($this->playerWith(0))->get('/tienda')
            ->assertInertia(fn ($page) => $page->where('packs.0.price', 777));
    }

    public function test_ca_p05_f01_a_c02_boton_desactivado_y_te_faltan_x_monedas(): void
    {
        $this->actingAs($this->playerWith(1200))
            ->get('/tienda')
            ->assertInertia(fn ($page) => $page
                ->where('packs.0.missing', 0)      // 1200 ≥ 1000: se puede comprar
                ->where('packs.1.missing', 1300)   // 2500 − 1200
                ->where('packs.2.missing', 3800)); // 5000 − 1200
    }

    public function test_ca_p05_f01_a_c02_saldo_igual_al_precio_alcanza(): void
    {
        $this->actingAs($this->playerWith(1000))->get('/tienda')
            ->assertInertia(fn ($page) => $page->where('packs.0.missing', 0)->where('packs.1.missing', 1500));
    }

    public function test_ca_p01_f02_a_c02_tienda_redirige_a_login_sin_sesion(): void
    {
        $this->get('/tienda')->assertRedirect('/login');
    }
}
