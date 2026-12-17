<?php

namespace Tests\Feature\Shop;

use App\Events\PackOpened;
use App\Models\UnopenedPack;
use App\Models\User;
use App\Services\GiftedPackOpener;
use App\Services\PackGifts;
use Database\Seeders\CardSeeder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Random\Engine\Mt19937;
use Random\Randomizer;
use Tests\TestCase;

/** v0.6/17: sin AC en la spec (GAP-092); los criterios son locales a la unidad. */
class GiftedPacksTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CardSeeder::class);
        Event::fake([PackOpened::class]);
        $this->app->instance(Randomizer::class, new Randomizer(new Mt19937(2026)));
    }

    private function grant(User $user, string $reason = 'expansion_p2', int $count = 2): void
    {
        app(PackGifts::class)->grant($user, 'normal', $reason, $count);
    }

    public function test_v06_17_regalo_deja_dos_sobres_sin_abrir(): void
    {
        $user = User::factory()->create();
        $this->grant($user);

        $this->assertSame(2, UnopenedPack::where('user_id', $user->id)->whereNull('opened_at')->count());
        $unopened = app(PackGifts::class)->unopenedFor($user);
        $this->assertSame(['count' => 2, 'byType' => ['normal' => 2]], ['count' => $unopened['count'], 'byType' => $unopened['byType']]);
        $this->assertSame(['normal', 'normal'], array_column($unopened['packs'], 'type'));
        $this->assertSame(UnopenedPack::where('user_id', $user->id)->orderBy('id')->pluck('id')->all(), array_column($unopened['packs'], 'id'));
    }

    public function test_v06_17_idempotencia_mismo_motivo_no_duplica(): void
    {
        $user = User::factory()->create();
        $this->grant($user);
        $this->grant($user);
        $this->assertSame(2, UnopenedPack::where('user_id', $user->id)->count());

        // Aunque ya los haya abierto, el mismo motivo no vuelve a regalar.
        $this->actingAs($user)->postJson('/sobres/'.UnopenedPack::first()->id.'/abrir')->assertOk();
        $this->grant($user);
        $this->assertSame(2, UnopenedPack::where('user_id', $user->id)->count());

        $this->grant($user, 'otro_motivo', 1);
        $this->assertSame(3, UnopenedPack::where('user_id', $user->id)->count());
    }

    public function test_v06_17_abrir_da_5_cartas_sin_cobrar_y_deja_uno_menos(): void
    {
        $user = User::factory()->create();
        $coinsBefore = $user->fresh()->coins;
        $this->grant($user);

        $response = $this->actingAs($user)->postJson('/sobres/'.UnopenedPack::first()->id.'/abrir')->assertOk();

        $this->assertCount(5, $response->json('cards'));
        $this->assertSame(1, app(PackGifts::class)->unopenedFor($user)['count']);
        $this->assertDatabaseMissing('coin_transactions', ['user_id' => $user->id, 'reason' => 'pack_purchase']);
        $newCoins = collect($response->json('cards'))->sum('coins');
        $this->assertSame($coinsBefore + $newCoins, $user->fresh()->coins);
    }

    public function test_v06_17_ajeno_403_y_ya_abierto_404(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $this->grant($owner);
        $id = UnopenedPack::first()->id;

        $this->actingAs($other)->postJson("/sobres/{$id}/abrir")->assertForbidden();
        $this->assertNull(UnopenedPack::find($id)->opened_at);

        $this->actingAs($owner)->postJson("/sobres/{$id}/abrir")->assertOk();
        $this->actingAs($owner)->postJson("/sobres/{$id}/abrir")->assertNotFound();
    }

    public function test_v06_17_concurrencia_un_sobre_se_abre_una_sola_vez(): void
    {
        $user = User::factory()->create();
        $this->grant($user, 'x', 1);
        $id = UnopenedPack::first()->id;
        $opener = app(GiftedPackOpener::class);

        // Con SQLite no hay hilos reales: la segunda llamada es la que llegaría tras esperar el bloqueo de la fila.
        $opener->open($user, $id);
        $this->expectException(ModelNotFoundException::class);
        $opener->open($user, $id);
    }

    public function test_v06_17_prop_compartida_unopened_packs(): void
    {
        $user = User::factory()->create();
        $this->grant($user);

        $this->actingAs($user)->get('/tienda')
            ->assertInertia(fn ($page) => $page->where('unopenedPacks.count', 2)->where('unopenedPacks.byType.normal', 2));
    }
}
