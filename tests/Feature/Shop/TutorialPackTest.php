<?php

namespace Tests\Feature\Shop;

use App\Actions\Jetstream\DeleteUser;
use App\Enums\CoinReason;
use App\Enums\MatchStatus;
use App\Enums\PackType;
use App\Models\Card;
use App\Models\CoinTransaction;
use App\Models\GameMatch;
use App\Models\User;
use App\Services\PackOpener;
use App\Services\TutorialReward;
use App\Services\TutorialStarter;
use App\Services\Wallet;
use Database\Seeders\CardSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use RuntimeException;
use Tests\Feature\Match\Concerns\BuildsMatchTables;
use Tests\TestCase;

/**
 * Sobre del tutorial (v0.4/09, CAP22-F01-AC04, AC07, OQ-030): completar el tutorial por primera vez abre un sobre Normal gratis, una
 * sola vez por cuenta, en la misma transacción que el cierre de la partida. Ejecuta el Node real y el `PackOpened` real (sin dobles de
 * test); el revelado del navegador (Play.vue y TutorialDone.vue) queda cubierto por Vitest y pendiente de prueba manual a 390 px (GAP-004).
 */
class TutorialPackTest extends TestCase
{
    use BuildsMatchTables;
    use RefreshDatabase;

    /** Las acciones de los pasos de `resources/js/Game/tutorial/steps.js`, en orden (las mismas que `TutorialTest`). */
    private const STEPS = [
        ['type' => 'play', 'handIndex' => 2, 'targets' => []],
        ['type' => 'endTurn'],
        ['type' => 'play', 'handIndex' => 3, 'targets' => [52]],
        ['type' => 'attack', 'attacker' => 50, 'target' => 'face'],
        ['type' => 'endTurn'],
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CardSeeder::class);
    }

    private function startTutorial(User $user): GameMatch
    {
        $this->actingAs($user)->post('/tutorial')->assertRedirect();

        return GameMatch::where('user_id', $user->id)->latest('id')->firstOrFail();
    }

    /** @param  array<string, mixed>  $action */
    private function act(User $user, GameMatch $match, int $seq, array $action): TestResponse
    {
        return $this->actingAs($user)->postJson("/partidas/{$match->id}/acciones", ['seq' => $seq, 'action' => $action]);
    }

    /** Juega los pasos 1 a 4 y deja el último (pasar turno) sin jugar. */
    private function playUntilLastStep(User $user, GameMatch $match): void
    {
        foreach (array_slice(self::STEPS, 0, 4) as $i => $action) {
            $this->act($user, $match, $i + 1, $action)->assertOk();
        }
    }

    /** Juega el tutorial entero y devuelve la respuesta del último paso. */
    private function complete(User $user, GameMatch $match): TestResponse
    {
        $this->playUntilLastStep($user, $match);

        return $this->act($user, $match, 5, self::STEPS[4])->assertOk();
    }

    private function purchases(User $user): int
    {
        return CoinTransaction::where('user_id', $user->id)->where('reason', CoinReason::PackPurchase->value)->count();
    }

    public function test_ca_p22_f01_a_c04_completar_da_un_sobre_y_repetir_no(): void
    {
        $user = $this->player();

        $first = $this->complete($user, $this->startTutorial($user));

        $this->assertSame('Normal', $first->json('tutorialPack.pack'));
        $this->assertCount(5, $first->json('tutorialPack.cards'));
        $this->assertNotNull($user->fresh()->tutorial_rewarded_at);

        // Repetir el tutorial: acaba igual, pero sin sobre y sin nada nuevo.
        $cardsAfter = $user->cards()->count();
        $txAfter = CoinTransaction::where('user_id', $user->id)->count();
        $again = $this->complete($user, $this->startTutorial($user));

        $this->assertArrayNotHasKey('tutorialPack', $again->json());
        $this->assertSame($cardsAfter, $user->cards()->count());
        $this->assertSame($txAfter, CoinTransaction::where('user_id', $user->id)->count());
    }

    public function test_ca_p22_f01_a_c04_completar_da_un_sobre_normal_gratis_una_sola_vez(): void
    {
        $user = $this->player();
        $ownedBefore = $user->cards()->pluck('cards.id')->all();
        $coinsBefore = $user->coins;

        $response = $this->complete($user, $this->startTutorial($user));

        $cards = $response->json('tutorialPack.cards');
        $this->assertCount(PackOpener::CARDS_PER_PACK, $cards);
        // Sobre Normal: solo las rarezas del Normal. La misma forma que la respuesta de la tienda (revelado de siempre).
        foreach ($cards as $item) {
            $this->assertContains($item['rarity'], ['comun', 'rara']);
            $this->assertEqualsCanonicalizing(['slug', 'name', 'rarity', 'isNew', 'coins', 'card'], array_keys($item));
        }
        // Gratis: ningún movimiento de cobro. Las repetidas abonan con el motivo del tutorial.
        $this->assertSame(0, $this->purchases($user));
        $refund = array_sum(array_column($cards, 'coins'));
        $paid = (int) CoinTransaction::where('user_id', $user->id)->where('reason', CoinReason::TutorialReward->value)->sum('amount');
        $this->assertSame($refund, $paid);
        $this->assertSame(0, CoinTransaction::where('user_id', $user->id)->where('reason', CoinReason::DuplicateRefund->value)->count());
        // Las cartas nuevas están en su colección; el saldo de la respuesta es el real tras el sobre.
        foreach ($cards as $item) {
            $this->assertTrue($user->cards()->where('slug', $item['slug'])->exists());
            $this->assertSame($item['isNew'], ! in_array(Card::where('slug', $item['slug'])->value('id'), $ownedBefore, true) && $item['isNew']);
        }
        // El saldo de la respuesta es el de justo después del sobre (el logro de OQ-030 se abona después del commit).
        $this->assertSame($coinsBefore + $refund, $response->json('tutorialPack.balance'));
        $this->assertSame(CoinTransaction::where('user_id', $user->id)->orderByDesc('id')->value('balance_after'), $user->fresh()->coins);

        // La cuenta queda marcada: completado y cobrado en el mismo cierre (GAP-084).
        $fresh = $user->fresh();
        $this->assertSame('completed', $fresh->tutorial_status);
        $this->assertNotNull($fresh->tutorial_rewarded_at);

        // Una segunda vez no abre otro (ni la última respuesta guardada cambia).
        $this->act($user, GameMatch::where('user_id', $user->id)->firstOrFail(), 5, self::STEPS[4])->assertOk();
        $this->assertSame(5, $this->cardsOpened($user));
    }

    /** Monedas de logros (el sobre cuenta para «Primer sobre», OQ-030) ya abonadas al jugador. */
    private function achievementCoins(User $user): int
    {
        return (int) CoinTransaction::where('user_id', $user->id)->where('reason', CoinReason::Achievement->value)->sum('amount');
    }

    /** Cartas que abrieron los sobres del tutorial de esta cuenta: las pistas son la suma de movimientos y cartas nuevas. */
    private function cardsOpened(User $user): int
    {
        return GameMatch::where('user_id', $user->id)->whereNotNull('last_response->tutorialPack')->get()
            ->sum(fn (GameMatch $m) => count($m->last_response['tutorialPack']['cards']));
    }

    public function test_dos_fines_simultaneos_no_dan_dos_sobres(): void
    {
        $user = $this->player();
        // Dos pestañas con dos tutoriales «en curso» (se saltan los límites del controlador para simular la carrera).
        $one = app(TutorialStarter::class)->start($user);
        $two = app(TutorialStarter::class)->start($user);
        foreach ([$one, $two] as $match) {
            $this->playUntilLastStep($user, $match);
        }

        $a = $this->act($user, $one, 5, self::STEPS[4])->assertOk();
        $b = $this->act($user, $two, 5, self::STEPS[4])->assertOk();

        $this->assertArrayHasKey('tutorialPack', $a->json());
        $this->assertArrayNotHasKey('tutorialPack', $b->json());
        $this->assertSame(1, CoinTransaction::where('user_id', $user->id)->where('reason', CoinReason::Achievement->value)->count());
        $this->assertSame(array_sum(array_column($a->json('tutorialPack.cards'), 'coins')), (int) CoinTransaction::where('user_id', $user->id)->where('reason', CoinReason::TutorialReward->value)->sum('amount'));
        $this->assertSame(5, $this->cardsOpened($user));
        $this->assertSame(MatchStatus::Finished, $two->fresh()->status);
    }

    public function test_dos_fines_simultaneos_con_el_modelo_desactualizado_no_dan_dos_sobres(): void
    {
        // La carrera de verdad: las dos peticiones leyeron al jugador antes de que ninguna cobrara. Con dos instancias que aún creen
        // que no ha cobrado, solo gana el UPDATE condicional a `tutorial_rewarded_at`: la guarda no puede estar en la memoria.
        $user = $this->player();
        $stale = User::findOrFail($user->id);
        $other = User::findOrFail($user->id);
        $reward = app(TutorialReward::class);

        $cardsBefore = $user->cards()->count();

        $first = DB::transaction(fn () => $reward->complete($stale));
        $second = DB::transaction(fn () => $reward->complete($other));

        $this->assertNotNull($first);
        $this->assertNull($second);
        $this->assertSame(0, $this->purchases($user));
        // Un solo sobre: las cartas nuevas y las monedas de repetidas son las de la primera apertura.
        $this->assertSame($cardsBefore + count(array_filter($first['cards'], fn ($c) => $c['isNew'])), $user->cards()->count());
        $this->assertSame(array_sum(array_column($first['cards'], 'coins')), (int) CoinTransaction::where('user_id', $user->id)->where('reason', CoinReason::TutorialReward->value)->sum('amount'));
    }

    public function test_el_reintento_del_ultimo_paso_devuelve_el_mismo_sobre_sin_abrir_otro(): void
    {
        $user = $this->player();
        $match = $this->startTutorial($user);
        $this->playUntilLastStep($user, $match);

        $first = $this->act($user, $match, 5, self::STEPS[4])->assertOk();
        $cards = $user->cards()->count();
        $tx = CoinTransaction::where('user_id', $user->id)->count();
        $retry = $this->act($user, $match, 5, self::STEPS[4])->assertOk();

        $this->assertSame($first->json('tutorialPack'), $retry->json('tutorialPack'));
        $this->assertSame($cards, $user->cards()->count());
        $this->assertSame($tx, CoinTransaction::where('user_id', $user->id)->count());
    }

    public function test_oq030_el_sobre_del_tutorial_desbloquea_abrir_tu_primer_sobre(): void
    {
        $user = $this->player();
        $this->assertDatabaseMissing('achievement_user', ['user_id' => $user->id, 'achievement_slug' => 'primer_sobre']);

        $this->complete($user, $this->startTutorial($user));

        // Con el `PackOpened` real: el logro es por abrir un sobre, no por la partida (OQ-030, CAP22-F01-AC07).
        $this->assertSame(1, DB::table('achievement_user')->where('user_id', $user->id)->where('achievement_slug', 'primer_sobre')->count());
        $this->assertSame(100, $this->achievementCoins($user));
        // Y sin que el sobre cuente dos veces: repetir el tutorial no lo vuelve a desbloquear ni a pagar.
        $this->complete($user, $this->startTutorial($user));
        $this->assertSame(1, DB::table('achievement_user')->where('user_id', $user->id)->where('achievement_slug', 'primer_sobre')->count());
        $this->assertSame(100, $this->achievementCoins($user));
    }

    public function test_ca_p22_f01_a_c07_el_tutorial_sigue_sin_dar_xp_ni_monedas_de_partida(): void
    {
        $user = $this->player();

        $this->complete($user, $this->startTutorial($user));

        $this->assertSame(0, $user->fresh()->xp);
        $this->assertSame(0, CoinTransaction::where('user_id', $user->id)->whereIn('reason', [CoinReason::MatchReward->value, CoinReason::LevelUp->value])->count());
        $this->assertSame(0, GameMatch::valid()->count());
    }

    public function test_el_sobre_no_sale_antes_de_terminar_el_tutorial(): void
    {
        $user = $this->player();
        $match = $this->startTutorial($user);

        foreach (array_slice(self::STEPS, 0, 4) as $i => $action) {
            $response = $this->act($user, $match, $i + 1, $action)->assertOk();
            $this->assertArrayNotHasKey('tutorialPack', $response->json());
            $this->assertStringNotContainsString('tutorialPack', json_encode($match->fresh()->last_response));
            $this->actingAs($user)->get("/partidas/{$match->id}")->assertInertia(fn ($page) => $page->where('tutorialPack', null));
        }
        $this->assertNull($user->fresh()->tutorial_rewarded_at);
        $this->assertSame('pending', $user->fresh()->tutorial_status);
        $this->assertSame(0, $this->cardsOpened($user));
    }

    public function test_al_recargar_el_fin_del_tutorial_vuelve_el_sobre_y_solo_a_su_dueno(): void
    {
        $user = $this->player();
        $match = $this->startTutorial($user);
        $response = $this->complete($user, $match);

        $this->actingAs($user)->get("/partidas/{$match->id}")
            ->assertInertia(fn ($page) => $page->where('tutorialPack', $response->json('tutorialPack')));
        $this->actingAs($this->player())->get("/partidas/{$match->id}")->assertNotFound();
    }

    public function test_si_el_sobre_falla_el_tutorial_no_se_cierra_ni_se_marca_y_el_reintento_lo_da(): void
    {
        $user = $this->player();
        $match = $this->startTutorial($user);
        $this->playUntilLastStep($user, $match);
        $coins = $user->fresh()->coins;

        $this->app->instance(PackOpener::class, new class extends PackOpener
        {
            public function __construct() {}

            public function openFree(User $user, PackType $type, CoinReason $refund): array
            {
                app(Wallet::class)->credit($user, 777, CoinReason::TutorialReward); // algo ya hecho dentro de la transacción
                throw new RuntimeException('Fallo al abrir el sobre');
            }
        });
        $this->withoutExceptionHandling();
        try {
            $this->act($user, $match, 5, self::STEPS[4]);
            $this->fail('Debía fallar.');
        } catch (RuntimeException) {
        }
        $this->withExceptionHandling();

        // Todo o nada: la partida sigue en curso en el paso 4, sin marca de cobro y sin nada entregado.
        $this->assertSame(MatchStatus::Started, $match->fresh()->status);
        $this->assertSame(4, $match->fresh()->seq);
        $fresh = $user->fresh();
        $this->assertNull($fresh->tutorial_rewarded_at);
        $this->assertSame('pending', $fresh->tutorial_status);
        $this->assertSame($coins, $fresh->coins);
        $this->assertSame(0, CoinTransaction::where('user_id', $user->id)->where('reason', CoinReason::TutorialReward->value)->count());

        // Con el servicio ya sano, el mismo envío cierra y da el sobre.
        $this->app->forgetInstance(PackOpener::class);
        $retry = $this->act($user, $match, 5, self::STEPS[4])->assertOk();
        $this->assertCount(5, $retry->json('tutorialPack.cards'));
        $this->assertSame(MatchStatus::Finished, $match->fresh()->status);
    }

    public function test_sin_cartas_obtenibles_el_tutorial_termina_igual_y_el_sobre_queda_pendiente(): void
    {
        $user = $this->player();
        $match = $this->startTutorial($user);
        $this->playUntilLastStep($user, $match);
        // El tutorial usa el catálogo guardado en la partida; solo el sorteo del sobre mira `obtainable`.
        Card::query()->update(['obtainable' => false]);

        $response = $this->act($user, $match, 5, self::STEPS[4])->assertOk();

        $this->assertArrayNotHasKey('tutorialPack', $response->json());
        $this->assertSame(MatchStatus::Finished, $match->fresh()->status);
        $fresh = $user->fresh();
        $this->assertSame('completed', $fresh->tutorial_status);
        $this->assertNull($fresh->tutorial_rewarded_at, 'Al repetirlo se podrá dar (GAP-084).');
    }

    public function test_el_sobre_gratis_con_todo_repetido_respeta_el_tope_de_500_del_normal(): void
    {
        // CAP05-F02-AC09: aunque las cinco cartas sean repetidas de la rareza más valiosa del Normal, devuelve como mucho 500.
        $user = $this->player();
        $user->cards()->syncWithoutDetaching(Card::where('is_token', false)->pluck('id')->all());
        $coins = $user->fresh()->coins;

        $response = $this->complete($user, $this->startTutorial($user));

        $refund = array_sum(array_column($response->json('tutorialPack.cards'), 'coins'));
        $this->assertLessThanOrEqual(500, $refund);
        $this->assertGreaterThan(0, $refund);
        $this->assertCount(0, array_filter($response->json('tutorialPack.cards'), fn ($c) => $c['isNew']));
        $this->assertSame($coins + $refund + $this->achievementCoins($user), $user->fresh()->coins);
    }

    public function test_quien_salto_el_tutorial_recibe_el_sobre_la_primera_vez_que_lo_completa(): void
    {
        $user = $this->player();
        $user->forceFill(['tutorial_status' => 'skipped'])->save();

        $response = $this->complete($user, $this->startTutorial($user));

        $this->assertCount(5, $response->json('tutorialPack.cards'));
        $this->assertSame('completed', $user->fresh()->tutorial_status);
    }

    public function test_borrar_la_cuenta_tras_el_sobre_no_deja_huerfanos(): void
    {
        $user = $this->player();
        $this->complete($user, $this->startTutorial($user));
        $id = $user->id;

        app(DeleteUser::class)->delete($user);

        $this->assertSame(0, DB::table('card_user')->where('user_id', $id)->count());
        $this->assertSame(0, CoinTransaction::where('user_id', $id)->count());
        $this->assertSame(0, DB::table('achievement_user')->where('user_id', $id)->count());
        $this->assertSame(0, GameMatch::count());
    }
}
