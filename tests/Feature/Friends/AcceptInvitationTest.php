<?php

namespace Tests\Feature\Friends;

use App\Enums\InvitationStatus;
use App\Enums\MatchMode;
use App\Enums\MatchStatus;
use App\Events\InvitationReceived;
use App\Events\InvitationResolved;
use App\Events\MatchStarted;
use App\Models\Friendship;
use App\Models\GameMatch;
use App\Models\MatchInvitation;
use App\Models\User;
use App\Services\Invitations;
use App\Services\MatchLifecycle;
use Database\Seeders\CardSeeder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Tests\Feature\Match\Concerns\BuildsMatchTables;
use Tests\TestCase;

/**
 * Aceptar, rechazar, cancelar y caducar invitaciones, y reglas de quién puede ser invitado (CAP18-F01-AC02, AC03, AC04).
 * Node corre de verdad (la partida se crea con `cli.js`). Pendiente de integración: Reverb real y dos navegadores; aquí los
 * eventos se comprueban con `Event::listen` (después del commit) y con la carga que se difundiría.
 */
class AcceptInvitationTest extends TestCase
{
    use BuildsMatchTables;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CardSeeder::class);
        config(['broadcasting.default' => 'null']);
        RateLimiter::clear('invitations');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    /** Jugador con el kit inicial y su mazo seleccionado (el kit crea el mazo). */
    private function friendPlayer(): User
    {
        $user = $this->player();
        $this->assertNotNull($user->selected_deck_id);

        return $user;
    }

    private function befriend(User $a, User $b): void
    {
        Friendship::create(['user_id' => $a->id, 'friend_id' => $b->id]);
        Friendship::create(['user_id' => $b->id, 'friend_id' => $a->id]);
    }

    /** @return array{0: User, 1: User, 2: MatchInvitation} anfitrión, invitado y la invitación pendiente */
    private function pending(): array
    {
        [$a, $b] = [$this->friendPlayer(), $this->friendPlayer()];
        $this->befriend($a, $b);

        return [$a, $b, app(Invitations::class)->send($a, $b)];
    }

    private function accept(User $as, MatchInvitation $invitation)
    {
        return $this->actingAs($as)->postJson("/invitaciones/{$invitation->id}/aceptar");
    }

    public function test_ca_p18_f01_a_c04_aceptar_crea_partida_con_los_dos_mazos(): void
    {
        [$a, $b, $invitation] = $this->pending();

        $response = $this->accept($b, $invitation)->assertOk();

        $match = GameMatch::sole();
        $response->assertJson(['matchId' => $match->id]);
        $this->assertSame(MatchMode::Friend, $match->mode);
        $this->assertSame(MatchStatus::Started, $match->status);
        $this->assertSame([$a->id, $a->selected_deck_id, $b->id, $b->selected_deck_id], [$match->user_id, $match->deck_id, $match->opponent_id, $match->opponent_deck_id]);
        $this->assertSame(InvitationStatus::Accepted, $invitation->fresh()->status);
        $this->assertSame($match->id, $invitation->fresh()->match_id);
    }

    public function test_ca_p18_f01_a_c04_aceptar_crea_partida_con_los_dos_mazos_y_reglas(): void
    {
        // Mismas reglas que contra la IA: empieza uno (al azar) y el que empieza segundo recibe un Twitch.
        $starters = [];
        for ($i = 0; $i < 6; $i++) {
            [$a, $b, $invitation] = $this->pending();
            $this->accept($b, $invitation)->assertOk();
            $match = GameMatch::latest('id')->first();
            $first = $match->state['cur'];
            $starters[] = $first;

            $handIds = fn (int $ch) => array_column($match->state['channels'][$ch]['hand'], 'id');
            $this->assertNotContains('twitch', $handIds($first), 'Quien empieza no recibe Twitch');
            $this->assertContains('twitch', $handIds(1 - $first), 'Quien empieza segundo recibe un Twitch');
            // Quien empieza segundo roba 4 y recibe el Twitch; quien empieza ya robó 3 y la de su turno.
            $this->assertCount(count($handIds($first)) + 1, $handIds(1 - $first));

            // Cada uno ve solo su canal: el anfitrión es el 0 y el invitado el 1.
            $this->assertSame(0, $match->channelOf($a));
            $this->assertSame(1, $match->channelOf($b));
            $this->actingAs($b)->get("/partidas/{$match->id}")->assertOk();
            $this->actingAs($a)->get("/partidas/{$match->id}")->assertOk();
            $this->actingAs($this->friendPlayer())->get("/partidas/{$match->id}")->assertNotFound();
            // Ya terminado para el siguiente par de la vuelta
            $match->forceFill(['status' => MatchStatus::Abandoned])->save();
        }
        $this->assertContains(0, $starters, 'El que empieza se sortea: sale a veces el canal 0');
        $this->assertContains(1, $starters, 'El que empieza se sortea: sale a veces el canal 1');
    }

    public function test_aceptar_dos_veces_409(): void
    {
        [, $b, $invitation] = $this->pending();

        $this->accept($b, $invitation)->assertOk();
        $this->accept($b, $invitation)->assertStatus(409)->assertJsonStructure(['message']);

        $this->assertSame(1, GameMatch::count());
    }

    public function test_ca_p18_f01_a_c04_aceptar_avisa_a_los_dos_despues_del_commit(): void
    {
        $seen = [];
        Event::listen(MatchStarted::class, function (MatchStarted $event) use (&$seen) {
            $seen[] = [array_map(fn ($c) => $c->name, $event->broadcastOn()), $event->broadcastWith()];
        });
        [$a, $b, $invitation] = $this->pending();

        $this->accept($b, $invitation)->assertOk();

        $match = GameMatch::sole();
        $this->assertCount(1, $seen);
        $this->assertSame(["private-player.{$a->id}", "private-player.{$b->id}"], $seen[0][0]);
        $this->assertSame(['matchId' => $match->id], $seen[0][1]);
    }

    public function test_ca_p18_f01_a_c04_un_aceptar_fallido_no_avisa_ni_deja_nada_a_medias(): void
    {
        $called = 0;
        Event::listen(MatchStarted::class, function () use (&$called) {
            $called++;
        });
        [$a, $b, $invitation] = $this->pending();
        $b->forceFill(['selected_deck_id' => null])->save();

        $this->accept($b, $invitation)->assertStatus(409);

        $this->assertSame(0, $called);
        $this->assertSame(0, GameMatch::count());
        $this->assertSame(InvitationStatus::Pending, $invitation->fresh()->status);
        $this->assertNull($invitation->fresh()->match_id);
    }

    public function test_ca_p18_f01_a_c04_solo_el_invitado_acepta_y_rechaza_y_solo_el_remitente_cancela(): void
    {
        [$a, $b, $invitation] = $this->pending();
        $tercero = $this->friendPlayer();

        foreach ([$tercero, $a] as $who) {
            $this->actingAs($who)->postJson("/invitaciones/{$invitation->id}/aceptar")->assertNotFound();
            $this->actingAs($who)->postJson("/invitaciones/{$invitation->id}/rechazar")->assertNotFound();
        }
        foreach ([$tercero, $b] as $who) {
            $this->actingAs($who)->postJson("/invitaciones/{$invitation->id}/cancelar")->assertNotFound();
        }
        $this->actingAs($b)->postJson('/invitaciones/99999/aceptar')->assertNotFound();

        $this->assertSame(InvitationStatus::Pending, $invitation->fresh()->status);
        $this->assertSame(0, GameMatch::count());
    }

    public function test_ca_p18_f01_a_c04_exige_sesion_iniciada(): void
    {
        [, , $invitation] = $this->pending();

        $this->postJson("/invitaciones/{$invitation->id}/aceptar")->assertUnauthorized();
        $this->assertSame(InvitationStatus::Pending, $invitation->fresh()->status);
    }

    public function test_ca_p18_f01_a_c04_nada_que_decida_el_servidor_viene_del_cliente(): void
    {
        [$a, $b, $invitation] = $this->pending();
        $otro = $this->friendPlayer();

        $this->actingAs($b)->postJson("/invitaciones/{$invitation->id}/aceptar", [
            'host_id' => $otro->id, 'deck_id' => $otro->selected_deck_id, 'opponent_deck_id' => $otro->selected_deck_id, 'seed' => 'a', 'mode' => 'single', 'status' => 'declined',
        ])->assertOk();

        $match = GameMatch::sole();
        $this->assertSame([$a->id, $b->id, $a->selected_deck_id, $b->selected_deck_id, MatchMode::Friend], [$match->user_id, $match->opponent_id, $match->deck_id, $match->opponent_deck_id, $match->mode]);
        $this->assertNotSame('a', $match->seed);
    }

    public function test_ca_p18_f01_a_c04_aceptar_exige_amistad_y_mazo_de_los_dos_y_no_estar_en_partida(): void
    {
        // Ya no son amigos
        [$a, $b, $invitation] = $this->pending();
        Friendship::query()->delete();
        $this->accept($b, $invitation)->assertStatus(409);
        $this->assertSame(0, GameMatch::count());

        // El anfitrión ya no tiene mazo seleccionado
        [$a, $b, $invitation] = $this->pending();
        $a->forceFill(['selected_deck_id' => null])->save();
        $this->accept($b, $invitation)->assertStatus(409);
        $this->assertSame(0, GameMatch::count());

        // El invitado ya está en una partida contra la IA
        [$a, $b, $invitation] = $this->pending();
        $this->start($b);
        $this->accept($b, $invitation)->assertStatus(409);
        $this->assertSame(1, GameMatch::count());
        $this->assertSame(InvitationStatus::Pending, $invitation->fresh()->status);

        // El anfitrión ya está en una partida contra la IA
        [$a, $b, $invitation] = $this->pending();
        $this->start($a);
        $this->accept($b, $invitation)->assertStatus(409);
        $this->assertSame(2, GameMatch::count());
    }

    public function test_ca_p18_f01_a_c02_aceptar_una_cancelada_caducada_o_rechazada_da_409_y_no_crea_partida(): void
    {
        foreach ([InvitationStatus::Cancelled, InvitationStatus::Declined, InvitationStatus::Expired] as $status) {
            [, $b, $invitation] = $this->pending();
            MatchInvitation::whereKey($invitation->id)->update(['status' => $status->value]);

            $this->accept($b, $invitation)->assertStatus(409);
        }

        [, $b, $late] = $this->pending();
        Carbon::setTestNow(now()->addSeconds(121));
        $this->accept($b, $late)->assertStatus(409);
        $this->assertSame(InvitationStatus::Expired, $late->fresh()->status);
        $this->assertSame(0, GameMatch::count());
    }

    public function test_ca_p18_f01_a_c02_caduca_cancela_rechaza_y_una_pendiente_por_jugador(): void
    {
        $resolved = [];
        Event::listen(InvitationResolved::class, function (InvitationResolved $event) use (&$resolved) {
            $resolved[] = [$event->invitationId, $event->broadcastWith()['status'], array_map(fn ($c) => $c->name, $event->broadcastOn())];
        });
        [$a, $b, $first] = $this->pending();
        $c = $this->friendPlayer();
        $this->befriend($a, $c);

        // Una sola pendiente enviada por jugador
        $this->actingAs($a)->post("/amigos/{$c->nick}/invitar")->assertSessionHasErrors('invitation');
        $this->assertSame(1, MatchInvitation::count());

        // Rechazar: desaparece para los dos
        $this->actingAs($b)->postJson("/invitaciones/{$first->id}/rechazar")->assertOk();
        $this->assertSame(InvitationStatus::Declined, $first->fresh()->status);
        $this->assertSame([[$first->id, 'declined', ["private-player.{$a->id}", "private-player.{$b->id}"]]], $resolved);

        // Cancelar: tras rechazar puede enviar otra, y esa la cancela
        $this->actingAs($a)->post("/amigos/{$c->nick}/invitar")->assertSessionHasNoErrors();
        $second = MatchInvitation::where('status', 'pending')->sole();
        $this->actingAs($a)->postJson("/invitaciones/{$second->id}/cancelar")->assertOk();
        $this->assertSame(InvitationStatus::Cancelled, $second->fresh()->status);
        $this->assertCount(2, $resolved);
        $this->actingAs($a)->postJson("/invitaciones/{$second->id}/cancelar")->assertStatus(409);
        $this->actingAs($c)->postJson("/invitaciones/{$second->id}/rechazar")->assertStatus(409);

        // Caducar: a los 2 minutos (OQ-018), por el comando y también por lectura, sin esperar a la tarea
        Carbon::setTestNow('2026-12-01 12:00:00');
        $third = app(Invitations::class)->send($a, $b);
        Carbon::setTestNow('2026-12-01 12:01:59');
        $this->artisan('invitations:expire')->assertSuccessful();
        $this->assertSame(InvitationStatus::Pending, $third->fresh()->status);
        Carbon::setTestNow('2026-12-01 12:02:01');
        $this->actingAs($b)->postJson("/invitaciones/{$third->id}/rechazar")->assertStatus(409);
        $this->artisan('invitations:expire')->assertSuccessful();
        $this->assertSame(InvitationStatus::Expired, $third->fresh()->status);
        $this->assertSame($third->id, collect($resolved)->last()[0]);
        $this->assertSame('expired', collect($resolved)->last()[1]);

        // Por lectura: una pendiente vencida no bloquea ni aparece
        Carbon::setTestNow('2026-12-01 13:00:00');
        $fourth = app(Invitations::class)->send($a, $b);
        Carbon::setTestNow('2026-12-01 13:05:00');
        $this->actingAs($b)->get('/menu')->assertInertia(fn ($page) => $page->where('invitations.received', []));
        $this->assertSame(InvitationStatus::Expired, $fourth->fresh()->status);
        $this->actingAs($a)->post("/amigos/{$b->nick}/invitar")->assertSessionHasNoErrors();
    }

    public function test_ca_p18_f01_a_c02_el_indice_unico_impide_dos_pendientes_del_mismo_remitente(): void
    {
        [$a, $b] = $this->pending();
        $c = $this->friendPlayer();

        // La base lo garantiza aunque dos peticiones se saltaran la comprobación del servicio.
        $this->expectException(UniqueConstraintViolationException::class);
        DB::transaction(fn () => DB::table('match_invitations')->insert([
            'from_id' => $a->id, 'to_id' => $c->id, 'status' => 'pending', 'expires_at' => now()->addMinutes(2), 'created_at' => now(), 'updated_at' => now(),
        ]));
    }

    public function test_ca_p18_f01_a_c02_lo_resuelto_no_cuenta_como_pendiente_en_el_indice(): void
    {
        [$a, , $first] = $this->pending();
        $c = $this->friendPlayer();
        MatchInvitation::whereKey($first->id)->update(['status' => 'cancelled']);

        DB::table('match_invitations')->insert([
            ['from_id' => $a->id, 'to_id' => $c->id, 'status' => 'pending', 'expires_at' => now()->addMinutes(2), 'created_at' => now(), 'updated_at' => now()],
        ]);

        $this->assertSame(2, MatchInvitation::count());
    }

    public function test_ca_p18_f01_a_c02_las_pendientes_recibidas_y_enviadas_llegan_al_cargar_la_pagina(): void
    {
        [$a, $b, $invitation] = $this->pending();

        $this->actingAs($b)->get('/menu')->assertInertia(fn ($page) => $page
            ->where('invitations.received.0.invitationId', $invitation->id)
            ->where('invitations.received.0.fromNick', $a->nick)
            ->where('invitations.sent', null));
        $this->actingAs($a)->get('/menu')->assertInertia(fn ($page) => $page
            ->where('invitations.received', [])
            ->where('invitations.sent.invitationId', $invitation->id)
            ->where('invitations.sent.toNick', $b->nick));

        // Sin filtrar nada de otros: un tercero no ve nada
        $this->actingAs($this->friendPlayer())->get('/menu')->assertInertia(fn ($page) => $page
            ->where('invitations.received', [])->where('invitations.sent', null));
    }

    public function test_ca_p18_f01_a_c03_no_amigo_sin_mazo_o_en_partida_no_se_puede_invitar(): void
    {
        Event::fake([InvitationReceived::class]);
        $a = $this->friendPlayer();
        $extrano = $this->friendPlayer();

        $noAmigo = $this->actingAs($a)->post("/amigos/{$extrano->nick}/invitar");
        $noExiste = $this->actingAs($a)->post('/amigos/nadie_existe/invitar');
        $this->assertSame($noExiste->getSession()->get('errors')->get('invitation'), $noAmigo->getSession()->get('errors')->get('invitation'));

        // Invitado sin mazo seleccionado
        $b = $this->friendPlayer();
        $this->befriend($a, $b);
        $b->forceFill(['selected_deck_id' => null])->save();
        $this->actingAs($a)->post("/amigos/{$b->nick}/invitar")->assertSessionHasErrors(['invitation' => "{$b->nick} no tiene mazo seleccionado"]);

        // Invitado en una partida contra la IA
        $c = $this->friendPlayer();
        $this->befriend($a, $c);
        $this->start($c);
        $this->actingAs($a)->post("/amigos/{$c->nick}/invitar")->assertSessionHasErrors(['invitation' => "{$c->nick} ya está en una partida"]);

        // Invitado en una partida contra un amigo: tanto el anfitrión como el invitado de esa partida
        $d = $this->friendPlayer();
        $e = $this->friendPlayer();
        $this->befriend($d, $e);
        $this->befriend($a, $d);
        $this->befriend($a, $e);
        $invitation = app(Invitations::class)->send($d, $e);
        $this->accept($e, $invitation)->assertOk();
        $this->actingAs($a)->post("/amigos/{$d->nick}/invitar")->assertSessionHasErrors(['invitation' => "{$d->nick} ya está en una partida"]);
        $this->actingAs($a)->post("/amigos/{$e->nick}/invitar")->assertSessionHasErrors(['invitation' => "{$e->nick} ya está en una partida"]);
        // Y quien está en una partida tampoco invita
        $this->actingAs($d)->post("/amigos/{$e->nick}/invitar")->assertSessionHasErrors(['invitation' => 'Ya estás en una partida']);

        $this->assertSame(1, MatchInvitation::count());
        Event::assertDispatchedTimes(InvitationReceived::class, 1); // solo la de la preparación (d -> e)
    }

    public function test_ga_p_043_la_partida_entre_amigos_cuenta_como_en_curso_para_los_dos(): void
    {
        [$a, $b, $invitation] = $this->pending();
        $this->accept($b, $invitation)->assertOk();
        $match = GameMatch::sole();
        $lifecycle = app(MatchLifecycle::class);

        $this->assertSame($match->id, $lifecycle->current($a)?->id);
        $this->assertSame($match->id, $lifecycle->current($b)?->id);
        $this->actingAs($b)->get('/menu')->assertInertia(fn ($page) => $page->where('currentMatch', $match->id));
        // «Jugar» lleva a cada uno a la partida en curso, no crea otra contra la IA
        $this->actingAs($b)->post('/partidas')->assertRedirect("/partidas/{$match->id}");
        $this->actingAs($a)->post('/partidas')->assertRedirect("/partidas/{$match->id}");
        $this->assertSame(1, GameMatch::count());

        // Caduca a las 24 h para los dos
        Carbon::setTestNow(now()->addHours(25));
        $this->assertSame(1, $lifecycle->abandonStale($b));
        $this->assertSame(MatchStatus::Abandoned, $match->fresh()->status);
    }

    public function test_ga_p_043_la_migracion_se_puede_revertir_y_volver_a_aplicar(): void
    {
        $migration = require database_path('migrations/2026_12_01_100000_add_resolution_to_match_invitations_table.php');

        $migration->down();
        $this->assertFalse(Schema::hasColumn('match_invitations', 'match_id'));

        $migration->up();
        $this->assertTrue(Schema::hasColumn('match_invitations', 'match_id'));
    }

    public function test_ca_p18_f01_a_c04_la_aceptacion_simultanea_solo_la_gana_una(): void
    {
        // Pendiente de integración: dos procesos reales a la vez. Aquí se simula la carrera con el UPDATE condicional:
        // otra petición resuelve la invitación entre la lectura y el UPDATE de aceptar.
        [, $b, $invitation] = $this->pending();
        Event::listen('eloquent.retrieved: '.MatchInvitation::class, function () use ($invitation) {
            static $done = false;
            if (! $done) {
                $done = true;
                MatchInvitation::whereKey($invitation->id)->update(['status' => 'cancelled']);
            }
        });

        $this->accept($b, $invitation)->assertStatus(409);

        $this->assertSame(0, GameMatch::count());
        $this->assertSame(InvitationStatus::Cancelled, $invitation->fresh()->status);
    }
}
