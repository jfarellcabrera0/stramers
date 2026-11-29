<?php

namespace Tests\Feature\Coins;

use App\Enums\CoinReason;
use App\Exceptions\InsufficientCoins;
use App\Models\CoinTransaction;
use App\Models\User;
use App\Services\Wallet;
use Database\Seeders\CardSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use RuntimeException;
use Tests\TestCase;

class WalletTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // El registro entrega el kit inicial, que necesita el catálogo sembrado.
        $this->seed(CardSeeder::class);
    }

    private function wallet(): Wallet
    {
        return app(Wallet::class);
    }

    private function playerWith(int $coins): User
    {
        $user = User::factory()->create();
        if ($coins > 0) {
            $this->wallet()->credit($user, $coins, CoinReason::StartingBalance);
        }

        return $user->fresh();
    }

    public function test_ca_p04_f02_a_c02_debit_sin_saldo_lanza_y_no_cambia(): void
    {
        $user = $this->playerWith(500);

        try {
            $this->wallet()->debit($user, 501, CoinReason::PackPurchase);
            $this->fail('Debía lanzar InsufficientCoins');
        } catch (InsufficientCoins $e) {
            $this->assertSame(500, $e->balance);
            $this->assertSame(501, $e->required);
        }

        $this->assertSame(500, $user->fresh()->coins);
        $this->assertSame(1, CoinTransaction::count()); // solo el abono inicial
    }

    public function test_ca_p04_f02_a_c02_debit_del_saldo_exacto_deja_cero(): void
    {
        $user = $this->playerWith(1000);

        $this->wallet()->debit($user, 1000, CoinReason::PackPurchase);

        $this->assertSame(0, $user->fresh()->coins);
    }

    public function test_ca_p04_f02_a_c02_importes_no_positivos_se_rechazan(): void
    {
        $user = $this->playerWith(100);

        foreach ([0, -5] as $amount) {
            foreach (['credit', 'debit'] as $method) {
                try {
                    $this->wallet()->{$method}($user, $amount, CoinReason::PackPurchase);
                    $this->fail("{$method}({$amount}) debía lanzar");
                } catch (InvalidArgumentException) {
                    // esperado
                }
            }
        }

        $this->assertSame(100, $user->fresh()->coins);
        $this->assertSame(1, CoinTransaction::count());
    }

    public function test_ca_p04_f02_a_c02_instancia_desactualizada_no_permite_gastar_dos_veces(): void
    {
        $user = $this->playerWith(1000);
        $stale = User::find($user->id); // otra copia en memoria, con coins = 1000

        $this->wallet()->debit($user, 800, CoinReason::PackPurchase);

        $this->assertSame(1000, $stale->coins);
        $this->expectException(InsufficientCoins::class);
        $this->wallet()->debit($stale, 800, CoinReason::PackPurchase);
    }

    public function test_ca_p04_f02_a_c03_cada_cambio_registra_movimiento_con_saldo_resultante(): void
    {
        $user = User::factory()->create();

        $this->wallet()->credit($user, 2000, CoinReason::StartingBalance);
        $this->wallet()->debit($user, 1000, CoinReason::PackPurchase, ['pack' => 'normal']);
        $this->wallet()->credit($user, 300, CoinReason::DuplicateRefund, ['card' => 'raid']);

        $rows = CoinTransaction::where('user_id', $user->id)->orderBy('id')->get();

        $this->assertSame([2000, -1000, 300], $rows->pluck('amount')->all());
        $this->assertSame([2000, 1000, 1300], $rows->pluck('balance_after')->all());
        $this->assertSame(
            ['starting_balance', 'pack_purchase', 'duplicate_refund'],
            $rows->map(fn ($r) => $r->reason->value)->all(),
        );
        $this->assertSame(['pack' => 'normal'], $rows[1]->meta);
        $this->assertNotNull($rows[0]->created_at);
        $this->assertSame(1300, $user->coins);
        $this->assertSame(1300, $user->fresh()->coins);
    }

    public function test_ca_p04_f02_a_c03_si_falla_el_registro_no_cambia_el_saldo(): void
    {
        $user = $this->playerWith(700);

        CoinTransaction::creating(fn () => throw new RuntimeException('fallo al registrar'));

        try {
            $this->wallet()->debit($user, 200, CoinReason::PackPurchase);
            $this->fail('Debía lanzar');
        } catch (RuntimeException) {
            // esperado
        }

        $this->assertSame(700, $user->fresh()->coins);
    }

    public function test_el_saldo_no_se_asigna_en_masa(): void
    {
        $user = new User;
        $user->fill(['coins' => 9999]);

        $this->assertNotSame(9999, $user->coins);
    }

    public function test_registro_abona_saldo_inicial_via_wallet(): void
    {
        $this->post('/register', [
            'name' => 'Nuevo',
            'nick' => 'nuevo_jugador',
            'email' => 'nuevo@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertRedirect('/menu');

        $user = User::where('email', 'nuevo@example.com')->firstOrFail();
        $this->assertSame(2000, $user->coins);

        $tx = CoinTransaction::where('user_id', $user->id)->get();
        $this->assertCount(1, $tx);
        $this->assertSame([2000, 2000, 'starting_balance'], [$tx[0]->amount, $tx[0]->balance_after, $tx[0]->reason->value]);
    }

    public function test_registro_fallido_no_deja_saldo_ni_movimientos(): void
    {
        $this->post('/register', [
            'name' => 'Nuevo', 'nick' => 'x', 'email' => 'nuevo@example.com',
            'password' => 'password', 'password_confirmation' => 'password',
        ])->assertSessionHasErrors('nick');

        $this->assertSame(0, CoinTransaction::count());
    }

    public function test_ca_p04_f02_a_c01_menu_muestra_saldo(): void
    {
        $user = $this->playerWith(1234);

        $this->actingAs($user)->get('/menu')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Menu')->where('coins', 1234));
    }
}
