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
 * Economía de las repetidas (v0.3.1/04, OQ-021): abrir sobres nunca da beneficio.
 * Los valores y el número de cartas se leen de la configuración y de PackOpener, no se repiten aquí.
 */
class PackEconomyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Doble de test: los logros que dispara PackOpened dan monedas y se prueban aparte (NonMatchAchievementsTest).
        Event::fake([PackOpened::class]);
    }

    private function playerWith(int $coins): User
    {
        $user = User::factory()->create();
        app(Wallet::class)->credit($user, $coins, CoinReason::StartingBalance);

        return $user->fresh();
    }

    /** Monedas del peor caso: todas las cartas del sobre repetidas de su rareza más valiosa, calculado con la configuración. */
    private function worstCase(PackType $pack): int
    {
        return PackOpener::CARDS_PER_PACK * max(array_map(
            fn (string $rarity) => (int) config("stramers.duplicate_coins.{$rarity}"),
            $pack->rarities(),
        ));
    }

    public function test_ca_p05_f02_a_c08_repetidas_dan_50_100_300_800(): void
    {
        $this->seed(CardSeeder::class);
        $this->app->instance(Randomizer::class, new Randomizer(new Mt19937(2026)));

        // Los valores acordados en OQ-021 están en la configuración...
        $this->assertSame(
            ['comun' => 50, 'rara' => 100, 'epica' => 300, 'legendaria' => 800],
            config('stramers.duplicate_coins'),
        );

        // ...y el sorteo con semilla los entrega por cada repetida de su rareza.
        foreach ([['streamer', PackType::Normal, 50], ['horcus', PackType::Normal, 100], ['xokas', PackType::Super, 300], ['grefg', PackType::Mega, 800]] as [$slug, $pack, $value]) {
            Card::query()->update(['obtainable' => false]);
            Card::where('slug', $slug)->update(['obtainable' => true]);
            $user = $this->playerWith(10000);
            $user->cards()->attach(Card::where('slug', $slug)->value('id'));

            $result = app(PackOpener::class)->open($user, $pack);

            $this->assertSame(array_fill(0, PackOpener::CARDS_PER_PACK, $value), array_column($result, 'coins'), $slug);
            $this->assertSame(10000 - $pack->price() + PackOpener::CARDS_PER_PACK * $value, $user->fresh()->coins, $slug);
            $this->assertSame(1, $user->cards()->count(), 'La repetida no se añade a la colección');
        }
    }

    public function test_ca_p05_f02_a_c09_ningun_sobre_devuelve_por_repetidas_tanto_como_su_precio(): void
    {
        foreach (PackType::cases() as $pack) {
            $worst = $this->worstCase($pack);

            $this->assertSame($worst, PackOpener::CARDS_PER_PACK * $pack->maxDuplicateCoins(), $pack->value);
            $this->assertLessThan($pack->price(), $worst, "{$pack->value}: el peor caso devuelve {$worst} por un sobre de {$pack->price()}");
        }
    }

    public function test_ca_p05_f02_a_c09_la_regla_detecta_un_valor_o_precio_que_la_rompe(): void
    {
        config(['stramers.duplicate_coins.rara' => 200]); // 5 × 200 = 1000: no es menor que el precio
        $this->assertGreaterThanOrEqual(PackType::Normal->price(), PackOpener::CARDS_PER_PACK * PackType::Normal->maxDuplicateCoins());

        config(['stramers.duplicate_coins.rara' => 100, 'stramers.packs.normal.price' => 500]);
        $this->assertGreaterThanOrEqual(PackType::Normal->price(), PackOpener::CARDS_PER_PACK * PackType::Normal->maxDuplicateCoins());
    }

    public function test_ca_p05_f02_a_c09_cien_sobres_normales_con_la_coleccion_completa_pierden_monedas(): void
    {
        $this->seed(CardSeeder::class);
        $this->app->instance(Randomizer::class, new Randomizer(new Mt19937(2026)));

        $pack = PackType::Normal;
        $user = $this->playerWith(1_000_000);
        $user->cards()->syncWithoutDetaching(
            Card::where('obtainable', true)->where('is_token', false)->whereIn('rarity', $pack->rarities())->pluck('id')->all(),
        );
        $start = $user->fresh()->coins;

        for ($i = 0; $i < 100; $i++) {
            $result = app(PackOpener::class)->open($user, $pack);
            $net = array_sum(array_column($result, 'coins')) - $pack->price();
            $this->assertLessThan(0, $net, "Sobre {$i}: beneficio {$net}");
        }

        $this->assertLessThan($start, $user->fresh()->coins);
    }
}
