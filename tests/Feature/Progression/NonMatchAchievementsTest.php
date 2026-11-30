<?php

namespace Tests\Feature\Progression;

use App\Enums\CoinReason;
use App\Enums\PackType;
use App\Events\PackOpened;
use App\Exceptions\InsufficientCoins;
use App\Models\Card;
use App\Models\CoinTransaction;
use App\Models\FriendRequest;
use App\Models\User;
use App\Services\Achievements;
use App\Services\Friends;
use App\Services\PackOpener;
use App\Services\StarterKit;
use App\Services\Wallet;
use Database\Seeders\CardSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Exceptions;
use LogicException;
use RuntimeException;
use Tests\TestCase;

/**
 * Logros que no dependen de una partida (v0.2/12). Sin dobles de test salvo el de fallo del último caso
 * (un Achievements que lanza); el resto va contra la base de datos real (sqlite).
 */
class NonMatchAchievementsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CardSeeder::class);
    }

    private function player(int $coins = 0): User
    {
        $user = User::factory()->create();
        if ($coins > 0) {
            app(Wallet::class)->credit($user, $coins, CoinReason::StartingBalance);
        }

        return $user->fresh();
    }

    /** @return array<int, string> */
    private function unlocked(User $user): array
    {
        return app(Achievements::class)->unlockedAt($user)->keys()->all();
    }

    private function rewards(User $user, string $slug)
    {
        return CoinTransaction::where('user_id', $user->id)
            ->where('reason', CoinReason::Achievement->value)
            ->where('meta->achievement', $slug);
    }

    public function test_ca_p14_f01_a_c03_abrir_primer_sobre_desbloquea_abona_y_notifica(): void
    {
        $user = $this->player(5000);

        app(PackOpener::class)->open($user, PackType::Normal);

        $this->assertContains('primer_sobre', $this->unlocked($user));
        $this->assertSame(100, $this->rewards($user, 'primer_sobre')->sole()->amount);
        $this->assertSame(
            'Logro desbloqueado: Primer sobre',
            $user->notifications()->get()->firstWhere('data.kind', 'achievement')->data['text'],
        );

        // Una sola vez: el segundo sobre no repite ni abona ni notifica.
        app(PackOpener::class)->open($user->fresh(), PackType::Normal);
        $this->assertSame(1, $this->rewards($user, 'primer_sobre')->count());
        $this->assertCount(1, $user->notifications()->get()->where('data.kind', 'achievement'));
    }

    public function test_ca_p14_f01_a_c03_mitad_y_catalogo_completo(): void
    {
        $user = $this->player();
        $obtainable = Card::where('obtainable', true)->where('is_token', false)->orderBy('id')->pluck('id');
        $total = $obtainable->count();
        $half = (int) ceil($total / 2);
        $this->assertGreaterThan(4, $total);

        // Invocaciones y cartas no obtenibles no cuentan para el reparto.
        $extra = Card::where(fn ($q) => $q->where('is_token', true)->orWhere('obtainable', false))->pluck('id')->all();
        $this->assertNotEmpty($extra);
        $user->cards()->attach($extra);
        $user->cards()->attach($obtainable->take($half - 1)->all());
        PackOpened::dispatch($user);
        $this->assertNotContains('mitad_catalogo', $this->unlocked($user));

        $user->cards()->attach($obtainable->get($half - 1));
        PackOpened::dispatch($user);
        $this->assertContains('mitad_catalogo', $this->unlocked($user));
        $this->assertNotContains('catalogo_completo', $this->unlocked($user));

        // Todas menos una: aún no; con todas, sí.
        $user->cards()->attach($obtainable->slice($half, $total - $half - 1)->all());
        PackOpened::dispatch($user);
        $this->assertNotContains('catalogo_completo', $this->unlocked($user));
        $user->cards()->attach($obtainable->last());
        PackOpened::dispatch($user);
        $this->assertContains('catalogo_completo', $this->unlocked($user));
        $this->assertSame(500, $this->rewards($user, 'catalogo_completo')->sole()->amount);
        $this->assertSame(250, $this->rewards($user, 'mitad_catalogo')->sole()->amount);
    }

    public function test_ca_p14_f01_a_c03_primer_mazo_propio_y_primer_amigo(): void
    {
        // El mazo inicial del kit no cuenta como «crear un mazo».
        $user = User::factory()->create();
        app(StarterKit::class)->grant($user);
        $this->assertNotContains('primer_mazo', $this->unlocked($user));

        $ids = $user->cards()->orderBy('cards.id')->limit(20)->pluck('cards.id')->all();
        $this->actingAs($user)->post('/mazos', ['name' => 'Mi mazo', 'cards' => $ids])->assertRedirect();
        $this->assertContains('primer_mazo', $this->unlocked($user));
        $this->assertSame(100, $this->rewards($user, 'primer_mazo')->sole()->amount);

        $this->post('/mazos', ['name' => 'Otro', 'cards' => $ids])->assertRedirect();
        $this->assertSame(1, $this->rewards($user, 'primer_mazo')->count());

        // Amistad: dos filas, una por sentido; el logro es para los dos y una vez cada uno.
        $a = $this->player();
        $b = $this->player();
        $c = $this->player();
        foreach ([[$a, $b], [$a, $c]] as [$sender, $recipient]) {
            $request = FriendRequest::create(['sender_id' => $sender->id, 'recipient_id' => $recipient->id]);
            $this->actingAs($recipient)->post("/amigos/solicitudes/{$request->id}/aceptar")->assertRedirect();
        }
        foreach ([$a, $b, $c] as $p) {
            $this->assertContains('primer_amigo', $this->unlocked($p));
            $this->assertSame(1, $this->rewards($p, 'primer_amigo')->count());
        }
    }

    public function test_compra_fallida_no_desbloquea(): void
    {
        $user = $this->player(10);

        try {
            app(PackOpener::class)->open($user, PackType::Normal);
            $this->fail('Debía faltar saldo');
        } catch (InsufficientCoins) {
        }
        $this->assertSame([], $this->unlocked($user));

        // Se emite tras el commit: dentro de la transacción aún no hay nada; si se revierte, nunca.
        $rich = $this->player(5000);
        // LogicException y no RuntimeException: la excepción de aserciones de PHPUnit hereda de RuntimeException.
        try {
            DB::transaction(function () use ($rich) {
                app(PackOpener::class)->open($rich, PackType::Normal);
                $this->assertSame([], $this->unlocked($rich), 'Antes del commit no se desbloquea nada');
                throw new LogicException('fallo posterior');
            });
        } catch (LogicException) {
        }
        $this->assertSame([], $this->unlocked($rich));
        $this->assertSame(0, $this->rewards($rich, 'primer_sobre')->count());

        // Con commit, el logro llega justo después.
        $ok = $this->player(5000);
        DB::transaction(function () use ($ok) {
            app(PackOpener::class)->open($ok, PackType::Normal);
            $this->assertSame([], $this->unlocked($ok));
        });
        $this->assertContains('primer_sobre', $this->unlocked($ok));
    }

    public function test_compra_fallida_amistad_revertida_no_desbloquea(): void
    {
        $a = $this->player();
        $b = $this->player();
        $request = FriendRequest::create(['sender_id' => $a->id, 'recipient_id' => $b->id]);

        try {
            DB::transaction(function () use ($request, $a, $b) {
                app(Friends::class)->accept($request, $b);
                $this->assertSame([], $this->unlocked($a));
                $this->assertSame([], $this->unlocked($b));
                throw new LogicException('fallo posterior');
            });
        } catch (LogicException) {
        }
        $this->assertSame([], $this->unlocked($a));
        $this->assertSame([], $this->unlocked($b));
    }

    public function test_ca_p14_f01_a_c03_fallo_al_desbloquear_no_rompe_la_compra(): void
    {
        // GAP-028: el listener captura y reporta; la compra ya confirmada se conserva.
        Exceptions::fake();
        $this->app->bind(Achievements::class, fn () => new class extends Achievements
        {
            public function unlock(User $user, string $slug): bool
            {
                throw new RuntimeException('boom');
            }
        });
        $user = $this->player(5000);

        $result = app(PackOpener::class)->open($user, PackType::Normal);

        $this->assertCount(PackOpener::CARDS_PER_PACK, $result);
        $this->assertSame(1, CoinTransaction::where('user_id', $user->id)->where('reason', CoinReason::PackPurchase->value)->count());
        Exceptions::assertReported(RuntimeException::class);
    }

    public function test_ca_p14_f01_a_c03_fallo_al_leer_el_catalogo_no_rompe_ni_pierde_el_segundo_evento(): void
    {
        // GAP-028: incluso si falla all(), accept() termina y se crean las dos filas.
        Exceptions::fake();
        $this->app->bind(Achievements::class, fn () => new class extends Achievements
        {
            public function all(): Collection
            {
                throw new RuntimeException('catálogo ilegible');
            }
        });
        $a = $this->player();
        $b = $this->player();
        $request = FriendRequest::create(['sender_id' => $a->id, 'recipient_id' => $b->id]);

        app(Friends::class)->accept($request, $b);

        $this->assertTrue(app(Friends::class)->areFriends($a, $b));
        Exceptions::assertReported(RuntimeException::class);
    }
}
