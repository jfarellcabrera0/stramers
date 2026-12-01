<?php

namespace Tests\Feature\Friends;

use App\Enums\InvitationStatus;
use App\Events\InvitationReceived;
use App\Models\Friendship;
use App\Models\MatchInvitation;
use App\Models\User;
use App\Services\Invitations;
use Illuminate\Broadcasting\BroadcastManager;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Tests\TestCase;

/**
 * Invitar a un amigo (CAP18-F01-AC01) y autorización del canal privado `private-player.{id}` (ADR-0008).
 * Reverb real queda fuera: los tests usan `Event::fake` y el broadcaster `reverb` solo para firmar la autorización.
 */
class InvitationTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function player(string $nick, bool $withDeck = true): User
    {
        $user = User::factory()->create(['nick' => $nick]);

        if ($withDeck) {
            $deck = $user->decks()->create(['name' => 'Mazo']);
            $user->forceFill(['selected_deck_id' => $deck->id])->save();
        }

        return $user->fresh();
    }

    private function befriend(User $a, User $b): void
    {
        Friendship::create(['user_id' => $a->id, 'friend_id' => $b->id]);
        Friendship::create(['user_id' => $b->id, 'friend_id' => $a->id]);
    }

    private function invite(User $from, string $nick, array $data = [])
    {
        return $this->actingAs($from)->post('/amigos/'.$nick.'/invitar', $data);
    }

    public function test_ca_p18_f01_a_c01_invitar_emite_evento_al_canal_del_amigo(): void
    {
        Event::fake([InvitationReceived::class]);
        Carbon::setTestNow('2026-11-30 12:00:00');
        $ana = $this->player('Ana_TV');
        $luis = $this->player('luis99');
        $this->befriend($ana, $luis);

        $this->invite($ana, 'luis99')->assertSessionHasNoErrors()->assertRedirect('/amigos');

        $invitation = MatchInvitation::sole();
        $this->assertSame([$ana->id, $luis->id], [$invitation->from_id, $invitation->to_id]);
        $this->assertSame(InvitationStatus::Pending, $invitation->status);
        $this->assertTrue($invitation->expires_at->equalTo(Carbon::now()->addSeconds(120)), 'Caduca a los 2 minutos (OQ-018)');

        Event::assertDispatchedTimes(InvitationReceived::class, 1);
        Event::assertDispatched(InvitationReceived::class, function (InvitationReceived $event) use ($invitation, $luis) {
            $channel = $event->broadcastOn();

            return $channel instanceof PrivateChannel
                && $channel->name === 'private-player.'.$luis->id
                && $event->broadcastWith()['invitationId'] === $invitation->id;
        });
    }

    public function test_ca_p18_f01_a_c01_la_carga_del_evento_tiene_solo_las_claves_del_contrato(): void
    {
        Event::fake([InvitationReceived::class]);
        Carbon::setTestNow('2026-11-30 12:00:00');
        $ana = $this->player('Ana_TV');
        $luis = $this->player('luis99');
        $this->befriend($ana, $luis);

        $invitation = app(Invitations::class)->send($ana, $luis);
        $event = new InvitationReceived($invitation);
        $payload = $event->broadcastWith();

        $this->assertSame(['expiresAt', 'fromNick', 'invitationId'], collect($payload)->keys()->sort()->values()->all());
        $this->assertSame($invitation->id, $payload['invitationId']);
        $this->assertSame('Ana_TV', $payload['fromNick']);
        $this->assertSame('2026-11-30T12:02:00+00:00', $payload['expiresAt']);
        $this->assertSame('InvitationReceived', $event->broadcastAs());
    }

    public function test_ca_p18_f01_a_c01_el_evento_se_difunde_despues_del_commit(): void
    {
        config(['broadcasting.default' => 'null']);
        $called = 0;
        Event::listen(InvitationReceived::class, function () use (&$called) {
            $called++;
        });
        $ana = $this->player('Ana_TV');
        $luis = $this->player('luis99');
        $this->befriend($ana, $luis);

        try {
            DB::transaction(function () use ($ana, $luis) {
                app(Invitations::class)->send($ana, $luis);
                throw new RuntimeException('fallo posterior');
            });
        } catch (RuntimeException) {
        }

        $this->assertSame(0, $called, 'Si la transacción se revierte, no se avisa de una invitación que no existe');
        $this->assertSame(0, MatchInvitation::count());
    }

    public function test_ca_p18_f01_a_c01_el_remitente_sale_de_la_sesion_nunca_del_cliente(): void
    {
        Event::fake([InvitationReceived::class]);
        $ana = $this->player('Ana_TV');
        $luis = $this->player('luis99');
        $eva = $this->player('eva_tv');
        $this->befriend($ana, $luis);

        $this->invite($ana, 'luis99', ['from_id' => $eva->id, 'to_id' => $eva->id, 'fromNick' => 'eva_tv', 'status' => 'accepted'])
            ->assertSessionHasNoErrors();

        $invitation = MatchInvitation::sole();
        $this->assertSame([$ana->id, $luis->id], [$invitation->from_id, $invitation->to_id]);
        $this->assertSame(InvitationStatus::Pending, $invitation->status);
    }

    public function test_ga_p_040_no_se_invita_a_quien_no_es_amigo_ni_se_filtra_si_existe(): void
    {
        Event::fake([InvitationReceived::class]);
        $ana = $this->player('Ana_TV');
        $this->player('extrano');

        $noAmigo = $this->invite($ana, 'extrano');
        $noAmigoErrors = $noAmigo->getSession()->get('errors')->get('invitation');
        $noExiste = $this->invite($ana, 'nadie_existe');
        $noExisteErrors = $noExiste->getSession()->get('errors')->get('invitation');

        $noAmigo->assertSessionHasErrors('invitation');
        $this->assertNotEmpty($noAmigoErrors);
        $this->assertSame($noAmigoErrors, $noExisteErrors, 'Mismo mensaje exista o no el nick');
        $this->assertSame($noAmigo->getStatusCode(), $noExiste->getStatusCode());
        $this->assertSame(0, MatchInvitation::count());
        Event::assertNotDispatched(InvitationReceived::class);
    }

    public function test_ca_p18_f01_a_c01_el_nick_se_busca_sin_distinguir_mayusculas(): void
    {
        Event::fake([InvitationReceived::class]);
        $ana = $this->player('Ana_TV');
        $luis = $this->player('luis99');
        $this->befriend($ana, $luis);

        $this->invite($ana, 'LUIS99')->assertSessionHasNoErrors();

        $this->assertSame($luis->id, MatchInvitation::sole()->to_id);
    }

    public function test_ca_p18_f01_a_c01_sin_mazo_seleccionado_no_se_invita(): void
    {
        Event::fake([InvitationReceived::class]);
        $ana = $this->player('Ana_TV', withDeck: false);
        $luis = $this->player('luis99');
        $this->befriend($ana, $luis);

        $this->invite($ana, 'luis99')->assertSessionHasErrors(['invitation' => 'Elige un mazo']);

        $this->assertSame(0, MatchInvitation::count());
        Event::assertNotDispatched(InvitationReceived::class);
    }

    public function test_ga_p_040_no_se_puede_invitar_a_uno_mismo(): void
    {
        Event::fake([InvitationReceived::class]);
        $ana = $this->player('Ana_TV');

        $this->invite($ana, 'Ana_TV')->assertSessionHasErrors(['invitation' => 'No puedes invitarte a ti mismo']);

        $this->assertSame(0, MatchInvitation::count());
    }

    public function test_ga_p_040_una_enviada_pendiente_por_jugador_pero_sin_regla_por_amigo(): void
    {
        Event::fake([InvitationReceived::class]);
        $ana = $this->player('Ana_TV');
        $luis = $this->player('luis99');
        $this->befriend($ana, $luis);

        $this->invite($ana, 'luis99')->assertSessionHasNoErrors();
        $this->invite($ana, 'luis99')->assertSessionHasErrors(['invitation' => 'Ya tienes una invitación pendiente']);

        // GAP-040 (actualizado por GAP-049): una pendiente enviada por jugador (CAP18-F01-AC02), no una por amigo.
        MatchInvitation::sole()->forceFill(['status' => InvitationStatus::Cancelled])->save();
        $this->invite($ana, 'luis99')->assertSessionHasNoErrors();
        $this->assertSame(2, MatchInvitation::count());
    }

    public function test_ca_p18_f01_a_c01_exige_sesion_iniciada(): void
    {
        Event::fake([InvitationReceived::class]);
        $this->player('luis99');

        $this->post('/amigos/luis99/invitar')->assertRedirect('/login');

        $this->assertSame(0, MatchInvitation::count());
    }

    public function test_ga_p_040_limite_de_frecuencia_de_invitaciones(): void
    {
        Event::fake([InvitationReceived::class]);
        $ana = $this->player('Ana_TV');

        for ($i = 0; $i < 10; $i++) {
            $this->invite($ana, 'nadie')->assertStatus(302);
        }

        $this->invite($ana, 'nadie')->assertStatus(429);
    }

    public function test_ga_p_040_la_migracion_se_puede_revertir_y_volver_a_aplicar(): void
    {
        $migration = require database_path('migrations/2026_11_30_130000_create_match_invitations_table.php');

        $migration->down();
        $this->assertFalse(Schema::hasTable('match_invitations'));

        $migration->up();
        $this->assertTrue(Schema::hasColumns('match_invitations', ['from_id', 'to_id', 'expires_at', 'status']));
    }

    private function useReverb(): void
    {
        config([
            'broadcasting.default' => 'reverb',
            'broadcasting.connections.reverb.key' => 'test-key',
            'broadcasting.connections.reverb.secret' => 'test-secret',
            'broadcasting.connections.reverb.app_id' => 'test-app',
        ]);
        // Los canales se registran en el broadcaster por defecto al arrancar (null en los tests): se repite con reverb.
        app(BroadcastManager::class)->purge();
        require base_path('routes/channels.php');
    }

    public function test_canal_privado_rechaza_una_sesion_invalidada(): void
    {
        $this->useReverb();
        $ana = $this->player('Ana_TV');
        $auth = ['socket_id' => '1234.5678', 'channel_name' => 'private-player.'.$ana->id];

        // La contraseña cambió desde otra sesión: el hash guardado en esta sesión ya no coincide.
        $this->actingAs($ana)->withSession(['password_hash_web' => 'hash-antiguo'])
            ->postJson('/broadcasting/auth', $auth)->assertUnauthorized();
    }

    public function test_canal_privado_solo_para_su_dueno(): void
    {
        $this->useReverb();
        $ana = $this->player('Ana_TV');
        $luis = $this->player('luis99');
        $auth = ['socket_id' => '1234.5678', 'channel_name' => 'private-player.'.$ana->id];

        $this->actingAs($ana)->postJson('/broadcasting/auth', $auth)
            ->assertOk()->assertJsonStructure(['auth']);

        $this->actingAs($luis)->postJson('/broadcasting/auth', $auth)->assertForbidden();

        auth()->forgetGuards();
        $this->postJson('/broadcasting/auth', $auth)->assertUnauthorized();
    }
}
