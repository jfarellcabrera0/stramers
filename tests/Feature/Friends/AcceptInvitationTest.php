<?php

namespace Tests\Feature\Friends;

use App\Enums\InvitationStatus;
use App\Enums\MatchMode;
use App\Enums\MatchStatus;
use App\Events\InvitationResolved;
use App\Events\MatchStarted;
use App\Models\Friendship;
use App\Models\GameMatch;
use App\Models\MatchInvitation;
use App\Services\Invitations;
use App\Services\SeedGenerator;
use Database\Seeders\CardSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Feature\Friends\Concerns\BuildsInvitations;
use Tests\Feature\Match\Concerns\BuildsMatchTables;
use Tests\TestCase;

/**
 * Aceptar una invitación pone a los dos amigos en la misma partida (CAP18-F01-AC04) y la concurrencia de aceptar (GAP-048).
 * Node corre de verdad (la partida se crea con `cli.js`). Pendiente de integración: Reverb real, dos navegadores y dos procesos
 * a la vez; aquí los eventos se comprueban con `Event::listen` (después del commit) y las carreras se simulan en un solo proceso.
 */
class AcceptInvitationTest extends TestCase
{
    use BuildsInvitations;
    use BuildsMatchTables;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CardSeeder::class);
        config(['broadcasting.default' => 'null']);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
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

    /** Semillas fijas que dan el canal 0 y el canal 1 como primero (comprobado con el motor): el sorteo es del motor, aquí no hay azar. */
    public static function startingSeeds(): array
    {
        return ['empieza el anfitrión' => [str_pad('2', 32, '0', STR_PAD_LEFT), 0], 'empieza el invitado' => [str_pad('1', 32, '0', STR_PAD_LEFT), 1]];
    }

    #[DataProvider('startingSeeds')]
    public function test_ca_p18_f01_a_c04_aceptar_crea_partida_con_los_dos_mazos_y_reglas(string $seed, int $starter): void
    {
        // Mismas reglas que contra la IA: empieza uno (sorteado por el motor) y el que empieza segundo recibe un Twitch.
        $this->app->instance(SeedGenerator::class, new class($seed) extends SeedGenerator
        {
            public function __construct(private readonly string $fixed) {}

            public function next(): string
            {
                return $this->fixed;
            }
        });
        [$a, $b, $invitation] = $this->pending();
        $this->accept($b, $invitation)->assertOk();
        $match = GameMatch::sole();

        $this->assertSame($starter, $match->state['cur']);
        $handIds = fn (int $ch) => array_column($match->state['channels'][$ch]['hand'], 'id');
        $this->assertNotContains('twitch', $handIds($starter), 'Quien empieza no recibe Twitch');
        $this->assertContains('twitch', $handIds(1 - $starter), 'Quien empieza segundo recibe un Twitch');
        // Quien empieza segundo roba 4 y recibe el Twitch; quien empieza ya robó 3 y la de su turno.
        $this->assertCount(count($handIds($starter)) + 1, $handIds(1 - $starter));

        // Cada uno ve solo su canal: el anfitrión es el 0 y el invitado el 1.
        $this->assertSame(0, $match->channelOf($a));
        $this->assertSame(1, $match->channelOf($b));
        $this->actingAs($b)->get("/partidas/{$match->id}")->assertOk();
        $this->actingAs($a)->get("/partidas/{$match->id}")->assertOk();
        $this->actingAs($this->friendPlayer())->get("/partidas/{$match->id}")->assertNotFound();
    }

    public function test_ca_p18_f01_a_c04_aceptar_dos_veces_409(): void
    {
        [, $b, $invitation] = $this->pending();

        $this->accept($b, $invitation)->assertOk();
        // El motivo es que ya estaba aceptada (no «ya estás en una partida»): lo da el estado de la invitación.
        $this->accept($b, $invitation)->assertStatus(409)->assertJson(['error' => 'invitation_unavailable', 'message' => 'La invitación ya se ha aceptado']);

        $this->assertSame(1, GameMatch::count());
    }

    public function test_ca_p18_f01_a_c04_aceptar_avisa_a_los_dos_despues_del_commit(): void
    {
        $seen = [];
        $levels = [];
        Event::listen(MatchStarted::class, function (MatchStarted $event) use (&$seen, &$levels) {
            $seen[] = [array_map(fn ($c) => $c->name, $event->broadcastOn()), $event->broadcastWith()];
            $levels[] = DB::transactionLevel();
        });
        [$a, $b, $invitation] = $this->pending();

        $this->accept($b, $invitation)->assertOk();

        $match = GameMatch::sole();
        $this->assertCount(1, $seen);
        // Solo queda la transacción de RefreshDatabase (nivel 1): el evento sale tras el commit de aceptar, no dentro.
        $this->assertSame([1], $levels);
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

    public function test_ca_p18_f01_a_c02_al_aceptar_se_cancela_la_invitacion_que_el_invitado_tenia_enviada(): void
    {
        $resolved = [];
        Event::listen(InvitationResolved::class, function (InvitationResolved $e) use (&$resolved) {
            $resolved[] = [$e->invitationId, $e->broadcastWith()['status']];
        });
        [$a, $b, $invitation] = $this->pending();
        $c = $this->friendPlayer();
        $this->befriend($b, $c);
        $sent = app(Invitations::class)->send($b, $c);

        $this->accept($b, $invitation)->assertOk();

        $this->assertSame(InvitationStatus::Cancelled, $sent->fresh()->status);
        $this->assertContains([$sent->id, 'cancelled'], $resolved);
        $this->actingAs($c)->postJson("/invitaciones/{$sent->id}/aceptar")->assertStatus(409);
    }

    public function test_ca_p18_f01_a_c04_el_404_es_el_mismo_para_una_invitacion_ajena_inexistente_o_mal_formada(): void
    {
        [$a, $b, $invitation] = $this->pending();
        $tercero = $this->friendPlayer();

        $ajena = $this->actingAs($tercero)->postJson("/invitaciones/{$invitation->id}/aceptar");
        $inexistente = $this->actingAs($tercero)->postJson('/invitaciones/99999/aceptar');
        $remitente = $this->actingAs($a)->postJson("/invitaciones/{$invitation->id}/aceptar");

        $ajena->assertNotFound();
        $this->assertSame($ajena->json('message'), $inexistente->json('message'), 'El cuerpo no distingue «ajena» de «no existe»');
        $this->assertSame($ajena->json('message'), $remitente->json('message'));
        $this->assertStringNotContainsString('MatchInvitation', (string) $ajena->json('message'));
        $this->actingAs($b)->postJson('/invitaciones/abc/aceptar')->assertNotFound();
    }
}
