<?php

namespace Tests\Feature\Match;

use App\Enums\InvitationStatus;
use App\Enums\MatchStatus;
use App\Events\InvitationReceived;
use App\Models\Deck;
use App\Models\GameMatch;
use App\Models\MatchInvitation;
use App\Models\User;
use App\Services\FriendMatchStarter;
use App\Services\Friends;
use App\Services\MatchLifecycle;
use Database\Seeders\CardSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Tests\Feature\Friends\Concerns\BuildsInvitations;
use Tests\Feature\Match\Concerns\BuildsFriendMatches;
use Tests\Feature\Match\Concerns\BuildsMatchTables;
use Tests\TestCase;

/**
 * La revancha (v0.3/10, CAP18-F03-AC03, GAP-060): una invitación nueva con las reglas de CAP18-F01 al terminar una partida entre
 * amigos. Pendiente de integración: Reverb y dos navegadores (los eventos se comprueban con `Event::listen` tras el commit).
 */
class FriendRematchTest extends TestCase
{
    use BuildsFriendMatches;
    use BuildsInvitations;
    use BuildsMatchTables;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CardSeeder::class);
        config(['broadcasting.default' => 'null']);
        RateLimiter::clear('match-actions');
        RateLimiter::clear('invitations');
    }

    private function rematch(User $as, GameMatch $match, array $data = [])
    {
        return $this->actingAs($as)->post("/partidas/{$match->id}/revancha", $data);
    }

    public function test_cap18_f03_ac03_revancha_envia_invitacion(): void
    {
        [$match, $a, $b] = $this->finishedMatch();
        $received = [];
        Event::listen(InvitationReceived::class, function (InvitationReceived $event) use (&$received) {
            $received[] = [array_map(fn ($c) => $c->name, [$event->broadcastOn()]), $event->broadcastWith()];
        });
        $this->assertNull(app(MatchLifecycle::class)->current($a), 'La partida terminada ya no cuenta como en curso.');
        $this->assertNull(app(MatchLifecycle::class)->current($b));

        // Pide el invitado (canal 1): la invitación es suya hacia el anfitrión, con las reglas de CAP18-F01.
        $this->rematch($b, $match)->assertRedirect()->assertSessionHasNoErrors();

        $invitation = MatchInvitation::sole();
        $this->assertSame([$b->id, $a->id, InvitationStatus::Pending], [$invitation->from_id, $invitation->to_id, $invitation->status]);
        $this->assertTrue($invitation->expires_at->between(now()->addSeconds(110), now()->addSeconds(121)), 'Caduca en 2 minutos.');
        $this->assertSame([["private-player.{$a->id}"]], array_column($received, 0));
        $this->assertSame(['invitationId' => $invitation->id, 'fromNick' => $b->nick, 'expiresAt' => $invitation->expires_at->toIso8601String()], $received[0][1]);
        // Quien la pide ve «Esperando a …» y el otro el aviso con Aceptar/Rechazar (prop compartida).
        $this->actingAs($b)->get('/menu')->assertInertia(fn ($page) => $page->where('invitations.sent.toNick', $a->nick));
        $this->actingAs($a)->get('/menu')->assertInertia(fn ($page) => $page->where('invitations.received.0.fromNick', $b->nick));
    }

    public function test_cap18_f03_ac03_flujo_completo_terminar_revancha_aceptar_nueva_partida(): void
    {
        [$match, $a, $b] = $this->finishedMatch(0);
        // Los mazos son los seleccionados EN ESE MOMENTO: el anfitrión de la revancha cambia el suyo.
        $other = Deck::forceCreate(['user_id' => $a->id, 'name' => 'Otro']);
        $other->cards()->sync($a->selectedDeck->cards()->pluck('cards.id')->all());
        $a->forceFill(['selected_deck_id' => $other->id])->save();

        $this->rematch($a, $match)->assertRedirect();
        $invitation = MatchInvitation::sole();
        $this->accept($b, $invitation)->assertOk();

        $new = GameMatch::where('id', '!=', $match->id)->sole();
        // Anfitrión (canal 0) = quien la pidió; mazos = los seleccionados al aceptar; la anterior sigue terminada y con su resultado.
        $this->assertSame([$a->id, $other->id, $b->id, $b->selected_deck_id, MatchStatus::Started], [$new->user_id, $new->deck_id, $new->opponent_id, $new->opponent_deck_id, $new->status]);
        $this->assertSame(MatchStatus::Finished, $match->fresh()->status);
        $this->assertSame('win', $match->fresh()->result);
        $this->assertSame($new->id, app(MatchLifecycle::class)->current($a)->id);
        $this->assertSame($new->id, app(MatchLifecycle::class)->current($b)->id);
        $this->actingAs($b)->get("/partidas/{$new->id}")->assertOk()->assertInertia(fn ($page) => $page->where('channel', 1)->where('rivalNick', $a->nick)->where('friend', true));
    }

    public function test_cap18_f03_ac03_revancha_rechazada_o_sin_responder_no_crea_partida_y_se_puede_repetir(): void
    {
        [$match, $a, $b] = $this->finishedMatch();

        $this->rematch($a, $match)->assertRedirect();
        $this->actingAs($b)->postJson('/invitaciones/'.MatchInvitation::sole()->id.'/rechazar')->assertOk();
        $this->rematch($a, $match)->assertRedirect()->assertSessionHasNoErrors();

        $this->assertSame(2, MatchInvitation::count());
        $this->assertSame(1, GameMatch::count());
    }

    public function test_cap18_f03_ac03_pulsar_dos_veces_no_crea_dos_invitaciones(): void
    {
        [$match, $a] = $this->finishedMatch();

        $this->rematch($a, $match)->assertRedirect()->assertSessionHasNoErrors();
        $this->rematch($a, $match)->assertSessionHasErrors(['invitation' => 'Ya tienes una invitación pendiente']);

        $this->assertSame(1, MatchInvitation::count());
    }

    public function test_cap18_f03_ac03_los_dos_piden_a_la_vez_y_al_aceptar_una_se_cancela_la_otra(): void
    {
        [$match, $a, $b] = $this->finishedMatch();

        $this->rematch($a, $match)->assertSessionHasNoErrors();
        $this->rematch($b, $match)->assertSessionHasNoErrors();
        $fromB = MatchInvitation::where('from_id', $b->id)->sole();
        $fromA = MatchInvitation::where('from_id', $a->id)->sole();
        $this->accept($b, $fromA)->assertOk();

        $this->assertSame(InvitationStatus::Cancelled, $fromB->fresh()->status);
        $this->assertSame(1, GameMatch::where('mode', 'friend')->where('status', 'started')->count());
    }

    public function test_cap18_f03_ac03_motivos_visibles_como_en_cap18_f01_ac03(): void
    {
        [$match, $a, $b] = $this->finishedMatch();

        // Ya no es amigo.
        app(Friends::class)->remove($a, $b);
        $this->rematch($a, $match)->assertSessionHasErrors(['invitation' => 'Solo puedes invitar a tus amigos']);
        $this->befriend($a, $b);

        // El rival ya está en otra partida.
        $c = $this->player();
        $other = app(FriendMatchStarter::class)->start($b, $b->selectedDeck, $c, $c->selectedDeck, $this->invitationBetween($b, $c));
        $this->rematch($a, $match)->assertSessionHasErrors(['invitation' => "{$b->nick} ya está en una partida"]);
        $this->rematch($b, $match)->assertSessionHasErrors(['invitation' => 'Ya estás en una partida']);
        $other->forceFill(['status' => MatchStatus::Abandoned])->save();

        // Sin mazo seleccionado, quien pide, o el rival.
        $a->forceFill(['selected_deck_id' => null])->save();
        $this->rematch($a, $match)->assertSessionHasErrors(['invitation' => 'Elige un mazo']);
        $a->forceFill(['selected_deck_id' => $a->decks()->value('id')])->save();
        $b->forceFill(['selected_deck_id' => null])->save();
        $this->rematch($a, $match)->assertSessionHasErrors(['invitation' => "{$b->nick} no tiene mazo seleccionado"]);

        $this->assertSame(0, MatchInvitation::where('status', 'pending')->count());
    }

    public function test_cap18_f03_ac03_solo_los_dos_de_su_partida_terminada_piden_revancha_y_el_rival_no_viene_del_cliente(): void
    {
        [$match, $a, $b] = $this->finishedMatch();
        $third = $this->player();
        $this->befriend($a, $third);

        // Un tercero: 404 (como al ver la partida); y no crea nada aunque se acompañe de un nick.
        $this->rematch($third, $match)->assertNotFound();
        $this->assertSame(0, MatchInvitation::count());
        // Un invitado y un rival que el cliente indica no cambian a quién va: siempre el otro jugador de ESA partida.
        $this->rematch($a, $match, ['nick' => $third->nick, 'to_id' => $third->id, 'opponent_id' => $third->id])->assertRedirect();
        $this->assertSame($b->id, MatchInvitation::sole()->to_id);

        // En curso, contra la IA o inexistente: 404, nada que repetir.
        MatchInvitation::query()->delete();
        $running = $this->friendMatch();
        $this->rematch($running[1], $running[0])->assertNotFound();
        $single = $this->start($a);
        $this->rematch($a, $single)->assertNotFound();
        $this->actingAs($a)->post('/partidas/999999/revancha')->assertNotFound();
        $this->assertSame(0, MatchInvitation::count());
    }

    public function test_cap18_f03_ac03_la_revancha_usa_el_mismo_limite_que_invitar(): void
    {
        [$match, $a] = $this->finishedMatch();
        RateLimiter::clear('invitations');

        $statuses = [];
        for ($i = 0; $i < 12; $i++) {
            $statuses[] = $this->rematch($a, $match)->getStatusCode();
        }

        $this->assertContains(429, $statuses, 'El límite de 10 invitaciones por minuto y jugador también frena la revancha.');
    }
}
