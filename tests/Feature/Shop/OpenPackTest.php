<?php

namespace Tests\Feature\Shop;

use App\Enums\CoinReason;
use App\Enums\PackType;
use App\Events\PackOpened;
use App\Exceptions\InsufficientCoins;
use App\Models\Card;
use App\Models\CoinTransaction;
use App\Models\User;
use App\Services\PackOpener;
use App\Services\Wallet;
use Database\Seeders\CardSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Random\Engine\Mt19937;
use Random\Randomizer;
use RuntimeException;
use Tests\TestCase;

class OpenPackTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CardSeeder::class);
        // Doble de test: aquí solo se prueba la tienda; los logros que dispara PackOpened (con sus monedas de
        // recompensa) se prueban en NonMatchAchievementsTest (v0.2/12).
        Event::fake([PackOpened::class]);
        // Azar con semilla: los sorteos son reproducibles.
        $this->app->instance(Randomizer::class, new Randomizer(new Mt19937(2026)));
    }

    private function playerWith(int $coins): User
    {
        $user = User::factory()->create();
        if ($coins > 0) {
            app(Wallet::class)->credit($user, $coins, CoinReason::StartingBalance);
        }

        return $user->fresh();
    }

    /** Deja un único tipo de carta obtenible, para que el sorteo sea determinista. */
    private function onlyObtainable(string ...$slugs): void
    {
        Card::query()->update(['obtainable' => false]);
        Card::whereIn('slug', $slugs)->update(['obtainable' => true]);
    }

    public function test_ca_p05_f02_a_c01_cobra_precio_y_entrega_5(): void
    {
        $user = $this->playerWith(2000);

        $response = $this->actingAs($user)->postJson('/tienda/sobres/normal')->assertOk();

        $cards = $response->json('cards');
        $this->assertCount(5, $cards);
        foreach ($cards as $card) {
            $this->assertEqualsCanonicalizing(
                ['slug', 'name', 'rarity', 'isNew', 'coins', 'card'],
                array_keys($card),
            );
        }

        $refunds = array_sum(array_column($cards, 'coins'));
        $this->assertSame(2000 - 1000 + $refunds, $response->json('balance'));
        $this->assertSame($response->json('balance'), $user->fresh()->coins);

        $news = collect($cards)->where('isNew', true)->pluck('slug')->unique();
        $this->assertSame($news->count(), $user->cards()->count());

        $purchase = CoinTransaction::where('user_id', $user->id)->where('reason', 'pack_purchase')->sole();
        $this->assertSame(-1000, $purchase->amount);
        $this->assertSame(['pack' => 'normal'], $purchase->meta);
    }

    public function test_ca_p05_f02_a_c01_cada_tipo_cobra_su_precio(): void
    {
        $this->onlyObtainable('streamer'); // 5 repetidas seguras: el reembolso es conocido

        foreach ([['normal', 1000], ['super', 2500], ['mega', 5000]] as [$type, $price]) {
            $user = $this->playerWith(10000);
            $this->onlyObtainable(match ($type) {
                'normal' => 'streamer', 'super' => 'streamer', 'mega' => 'horcus'
            });
            // Con todas las copias posibles, la repetida da monedas (GAP-095).
            $user->cards()->syncWithoutDetaching(Card::whereIn('slug', ['streamer', 'horcus'])->pluck('id')->mapWithKeys(fn ($id) => [$id => ['copies' => 2]])->all());

            $balance = $this->actingAs($user)->postJson("/tienda/sobres/{$type}")->assertOk()->json('balance');

            $refund = $type === 'mega' ? 5 * 100 : 5 * 50; // rara (horcus) o común (streamer), CAP05-F02-AC08
            $this->assertSame(10000 - $price + $refund, $balance, $type);
        }
    }

    public function test_ca_p05_f02_a_c02_rarezas_por_tipo_solo_obtenibles_sin_invocaciones(): void
    {
        // Trampas del error 4 de V2: cartas no obtenibles de cada rareza permitida.
        foreach (['comun', 'rara', 'epica', 'legendaria'] as $i => $rarity) {
            Card::create([
                'slug' => "trampa-{$rarity}", 'name' => "Trampa {$rarity}", 'category' => 'meme', 'rarity' => $rarity,
                'cost' => 1, 'text' => '', 'obtainable' => false, 'is_token' => false,
            ]);
        }
        // Invocaciones marcadas por error como obtenibles (dato inconsistente): nunca deben salir (CAP02-F01-AC03).
        Card::where('is_token', true)->update(['obtainable' => true]);

        foreach (PackType::cases() as $pack) {
            // 80 sobres pagados sin contar con las repetidas, que ya no los financian (CAP05-F02-AC09).
            $user = $this->playerWith(80 * $pack->price());
            $seen = [];

            for ($i = 0; $i < 80; $i++) {
                foreach (app(PackOpener::class)->open($user, $pack) as $drawn) {
                    $seen[$drawn['card']->rarity] = true;
                    $this->assertContains($drawn['card']->rarity, $pack->rarities(), $pack->value);
                    $this->assertTrue($drawn['card']->obtainable, $drawn['card']->slug);
                    $this->assertFalse($drawn['card']->is_token, $drawn['card']->slug);
                    $this->assertStringStartsNotWith('trampa-', $drawn['card']->slug);
                    $this->assertNotContains($drawn['card']->slug, ['illojuan', 'golem', 'roedor', 'espectador']);
                }
            }

            $this->assertEqualsCanonicalizing($pack->rarities(), array_keys($seen), "{$pack->value} produce todas sus rarezas");
        }
    }

    public function test_ca_p05_f02_a_c08_repetidas_se_convierten_en_monedas(): void
    {
        $casos = [
            ['comun', 'streamer', 'normal', 1000, 50],
            ['rara', 'horcus', 'normal', 1000, 100],
            ['epica', 'xokas', 'super', 2500, 300],
            ['legendaria', 'grefg', 'mega', 5000, 800],
        ];

        foreach ($casos as [$rarity, $slug, $pack, $price, $value]) {
            $this->onlyObtainable($slug);
            $this->assertSame($rarity, Card::where('slug', $slug)->value('rarity'));

            $user = $this->playerWith(10000);
            $user->cards()->attach(Card::where('slug', $slug)->value('id'), ['copies' => Card::maxCopies($rarity)]);

            $response = $this->actingAs($user)->postJson("/tienda/sobres/{$pack}")->assertOk();

            $this->assertSame(10000 - $price + 5 * $value, $response->json('balance'), $rarity);
            $this->assertSame(1, $user->cards()->count(), 'La repetida no se añade a la colección');
            foreach ($response->json('cards') as $card) {
                $this->assertFalse($card['isNew']);
                $this->assertSame($value, $card['coins']);
            }
        }
    }

    public function test_ca_p05_f02_a_c08_poseida_y_repetida_en_el_mismo_sobre(): void
    {
        $this->onlyObtainable('streamer'); // el sorteo siempre saca la misma carta
        $user = $this->playerWith(1000);

        $cards = $this->actingAs($user)->postJson('/tienda/sobres/normal')->assertOk()->json('cards');

        // Nueva, segunda copia (sin monedas, GAP-095) y tres repetidas por encima del límite.
        $this->assertSame([true, false, false, false, false], array_column($cards, 'isNew'));
        $this->assertSame([0, 0, 50, 50, 50], array_column($cards, 'coins'));
        $this->assertSame(1, $user->cards()->count());
        $this->assertSame(2, (int) $user->cards()->first()->pivot->copies);
        $this->assertSame(150, $user->fresh()->coins); // 1000 − 1000 + 3 × 50
        $this->assertSame(3, CoinTransaction::where('reason', 'duplicate_refund')->count());
    }

    public function test_ca_p05_f02_a_c04_fallo_a_mitad_no_cobra_ni_entrega(): void
    {
        $this->onlyObtainable('streamer'); // 1.ª carta nueva, 2.ª repetida → abono → falla
        $user = $this->playerWith(1500);
        $antes = CoinTransaction::count();

        CoinTransaction::creating(function ($tx) {
            if ($tx->reason === CoinReason::DuplicateRefund) {
                throw new RuntimeException('fallo forzado tras el cobro');
            }
        });

        try {
            app(PackOpener::class)->open($user, PackType::Normal);
            $this->fail('Debía fallar');
        } catch (RuntimeException $e) {
            $this->assertSame('fallo forzado tras el cobro', $e->getMessage());
        }

        $this->assertSame(1500, $user->fresh()->coins, 'No se cobra nada');
        $this->assertSame(0, $user->cards()->count(), 'No se entrega ninguna carta');
        $this->assertSame($antes, CoinTransaction::count());
    }

    public function test_ca_p05_f02_a_c04_fallo_en_la_peticion_no_cobra(): void
    {
        $this->onlyObtainable('streamer');
        $user = $this->playerWith(1500);
        CoinTransaction::creating(fn ($tx) => $tx->reason === CoinReason::DuplicateRefund ? throw new RuntimeException('x') : null);

        $this->actingAs($user)->postJson('/tienda/sobres/normal')->assertStatus(500);

        $this->assertSame(1500, $user->fresh()->coins);
        $this->assertSame(0, $user->cards()->count());
    }

    public function test_ca_p05_f02_a_c05_compras_simultaneas_solo_una_con_saldo_justo(): void
    {
        $user = $this->playerWith(1000);
        $segunda = User::find($user->id); // otra petición en curso, con el saldo antiguo en memoria
        $this->assertSame(1000, $segunda->coins);

        app(PackOpener::class)->open($user, PackType::Normal);

        $this->expectException(InsufficientCoins::class);
        app(PackOpener::class)->open($segunda, PackType::Normal);
    }

    public function test_ca_p05_f02_a_c05_la_segunda_compra_responde_422(): void
    {
        $this->onlyObtainable('streamer');
        $user = $this->playerWith(1000);

        $this->actingAs($user)->postJson('/tienda/sobres/normal')->assertOk();
        // El reembolso de repetidas deja saldo; lo vaciamos para comprobar el rechazo.
        $user->forceFill(['coins' => 0])->save();

        $this->actingAs($user->fresh())->postJson('/tienda/sobres/normal')
            ->assertStatus(422)
            ->assertJson(['error' => 'insufficient_coins']);
    }

    public function test_ca_p05_f02_a_c06_ignora_destinatario_y_cartas_del_cliente(): void
    {
        $this->onlyObtainable('streamer', 'horcus', 'mixwell');
        $comprador = $this->playerWith(5000);
        $victima = $this->playerWith(0);
        $legendaria = Card::where('slug', 'grefg')->value('id');

        $this->actingAs($comprador)->postJson('/tienda/sobres/normal', [
            'user_id' => $victima->id,
            'user' => $victima->nick,
            'nick' => $victima->nick,
            'cards' => [$legendaria],
            'data' => ['cards' => [$legendaria], 'user_id' => $victima->id],
            'card_ids' => [$legendaria],
        ])->assertOk();

        $this->assertSame(0, $victima->cards()->count(), 'Nada va a otro jugador');
        $this->assertSame(0, $victima->fresh()->coins);
        $this->assertFalse($comprador->cards()->where('cards.id', $legendaria)->exists(), 'El cliente no elige cartas');
        $this->assertGreaterThan(0, $comprador->cards()->count());
        $this->assertSame(1, CoinTransaction::where('user_id', $comprador->id)->where('reason', 'pack_purchase')->count());
    }

    public function test_saldo_insuficiente_422(): void
    {
        $user = $this->playerWith(999);

        $this->actingAs($user)->postJson('/tienda/sobres/normal')
            ->assertStatus(422)
            ->assertJson(['error' => 'insufficient_coins']);

        $this->assertSame(999, $user->fresh()->coins);
        $this->assertSame(0, $user->cards()->count());
    }

    public function test_tipo_de_sobre_inexistente_404(): void
    {
        $this->actingAs($this->playerWith(9999))->postJson('/tienda/sobres/dorado')->assertNotFound();
    }

    public function test_sin_cartas_obtenibles_503_y_no_cobra(): void
    {
        Card::query()->update(['obtainable' => false]);
        $user = $this->playerWith(2000);

        $this->actingAs($user)->postJson('/tienda/sobres/normal')
            ->assertStatus(503)
            ->assertJson(['error' => 'empty_pool']);

        $this->assertSame(2000, $user->fresh()->coins);
    }

    public function test_comprar_requiere_sesion(): void
    {
        $this->postJson('/tienda/sobres/normal')->assertUnauthorized();
    }

    public function test_ca_p05_f02_a_c10_legendaria_solo_admite_una_copia(): void
    {
        $this->onlyObtainable('grefg');
        $user = $this->playerWith(5000);

        $cards = $this->actingAs($user)->postJson('/tienda/sobres/mega')->assertOk()->json('cards');

        $this->assertSame([0, 800, 800, 800, 800], array_column($cards, 'coins'));
        $this->assertSame(1, (int) $user->cards()->first()->pivot->copies);
    }
}
