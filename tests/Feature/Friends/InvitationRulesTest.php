<?php

namespace Tests\Feature\Friends;

use App\Enums\InvitationStatus;
use App\Enums\MatchStatus;
use App\Events\InvitationReceived;
use App\Events\InvitationResolved;
use App\Models\GameMatch;
use App\Models\MatchInvitation;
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
use Tests\Feature\Friends\Concerns\BuildsInvitations;
use Tests\Feature\Match\Concerns\BuildsMatchTables;
use Tests\TestCase;

/**
 * Rechazar, cancelar y caducar invitaciones y quién puede ser invitado (CAP18-F01-AC02, AC03, GAP-043, GAP-047, GAP-049).
 * Pendiente de integración: Reverb real y el programador de tareas; los eventos se comprueban con `Event::listen` tras el commit.
 */
class InvitationRulesTest extends TestCase
{
    use BuildsInvitations;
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

    public function test_ca_p18_f01_a_c02_caduca_cancela_rechaza_y_una_pendiente_por_jugador(): void
    {
        $resolved = [];
        $levels = [];
        Event::listen(InvitationResolved::class, function (InvitationResolved $event) use (&$resolved, &$levels) {
            $resolved[] = [$event->invitationId, $event->broadcastWith()['status'], array_map(fn ($c) => $c->name, $event->broadcastOn())];
            $levels[] = DB::transactionLevel();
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

        // Los avisos salen tras el commit: solo queda la transacción de RefreshDatabase (nivel 1), nunca la del servicio.
        $this->assertSame(array_fill(0, count($resolved), 1), $levels);

        // Por lectura: una pendiente vencida no bloquea ni aparece
        Carbon::setTestNow('2026-12-01 13:00:00');
        $fourth = app(Invitations::class)->send($a, $b);
        Carbon::setTestNow('2026-12-01 13:05:00');
        $this->actingAs($b)->get('/menu')->assertInertia(fn ($page) => $page->where('invitations.received', []));
        $this->assertSame(InvitationStatus::Expired, $fourth->fresh()->status);
        $this->actingAs($a)->post("/amigos/{$b->nick}/invitar")->assertSessionHasNoErrors();
    }

    public function test_ga_p_048_enviar_bloquea_las_dos_filas_de_jugadores_por_id_ascendente(): void
    {
        // Interbloqueo A->B frente a B->A en Postgres (reproducido a mano con dos procesos: sin esto fallan ~7 % de los envíos con 40P01).
        // SQLite no bloquea filas, así que aquí se comprueba el orden de la sentencia de bloqueo, la misma que usa `InvitationAcceptor`.
        [$a, $b] = [$this->friendPlayer(), $this->friendPlayer()];
        $this->befriend($a, $b);
        $locks = [];

        DB::listen(function ($query) use (&$locks) {
            if (str_starts_with($query->sql, 'select "id" from "users" where "id" in')) {
                $locks[] = [$query->sql, $query->bindings];
            }
        });
        app(Invitations::class)->send($b, $a); // el remitente tiene el id mayor

        $this->assertCount(1, $locks);
        $this->assertStringContainsString('order by "id" asc', $locks[0][0]);
        $this->assertEqualsCanonicalizing([$a->id, $b->id], $locks[0][1]);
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

    public function test_ga_p_047_la_migracion_se_puede_revertir_y_volver_a_aplicar(): void
    {
        $migration = require database_path('migrations/2026_12_01_100000_add_resolution_to_match_invitations_table.php');

        $migration->down();
        $this->assertFalse(Schema::hasColumn('match_invitations', 'match_id'));

        $migration->up();
        $this->assertTrue(Schema::hasColumn('match_invitations', 'match_id'));
    }
}
