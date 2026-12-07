<?php

namespace Tests\Feature\Shop;

use App\Enums\CoinReason;
use App\Enums\PackType;
use App\Events\PackOpened;
use App\Models\Card;
use App\Models\User;
use App\Services\PackOpener;
use App\Services\Wallet;
use Database\Seeders\CardSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Random\Engine\Mt19937;
use Random\Randomizer;
use Tests\TestCase;

/**
 * Economía de las repetidas (v0.3.1/04, OQ-021): abrir sobres nunca puede dar beneficio.
 */
class PackEconomyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CardSeeder::class);
        // Doble de test: los logros que dispara PackOpened (con sus monedas) se prueban en NonMatchAchievementsTest.
        Event::fake([PackOpened::class]);
        $this->app->instance(Randomizer::class, new Randomizer(new Mt19937(2026)));
    }

    public function test_ca_p05_f02_a_c09_ningun_sobre_devuelve_por_repetidas_tanto_como_su_precio(): void
    {
        foreach (PackType::cases() as $pack) {
            $mostValuable = max(array_map(
                fn (string $rarity) => (int) config("stramers.duplicate_coins.{$rarity}"),
                $pack->rarities(),
            ));
            $worstCase = PackOpener::CARDS_PER_PACK * $mostValuable;

            $this->assertGreaterThan(0, $mostValuable, "{$pack->value}: cada rareza tiene valor de repetida");
            $this->assertLessThan(
                $pack->price(),
                $worstCase,
                "{$pack->value}: 5 repetidas de la rareza más valiosa ({$worstCase}) no pueden igualar el precio ({$pack->price()})",
            );
        }
    }

    public function test_ca_p05_f02_a_c09_cien_sobres_normales_con_la_coleccion_completa_pierden_monedas(): void
    {
        // El caso que encontró QA: con todas las comunes y raras, cada sobre Normal son 5 repetidas.
        $user = User::factory()->create();
        $user->cards()->attach(
            Card::where('obtainable', true)->where('is_token', false)->whereIn('rarity', PackType::Normal->rarities())->pluck('id')
        );
        $start = 1_000_000;
        app(Wallet::class)->credit($user, $start, CoinReason::StartingBalance);

        $opener = app(PackOpener::class);
        for ($i = 0; $i < 100; $i++) {
            $opener->open($user->fresh(), PackType::Normal);
        }

        $spent = $start - $user->fresh()->coins;
        $this->assertGreaterThan(0, $spent, 'Abrir 100 sobres Normales con la colección completa cuesta monedas');
        // Con común 50 y rara 100, cada sobre devuelve como mucho 500: se pierden al menos 50 000 en 100 sobres.
        $this->assertGreaterThanOrEqual(100 * (PackType::Normal->price() - 5 * 100), $spent);
    }
}
