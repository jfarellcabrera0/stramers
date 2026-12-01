<?php

namespace Tests\Feature\Match;

use App\Enums\InvitationStatus;
use App\Enums\MatchStatus;
use App\Events\InvitationReceived;
use App\Models\Deck;
use App\Models\GameMatch;
use App\Models\MatchInvitation;
use App\Models\User;
use App\Services\DifficultyRecord;
use App\Services\FriendMatchHistory;
use App\Services\FriendMatchStarter;
use App\Services\Friends;
use App\Services\MatchEngine;
use App\Services\MatchLifecycle;
use Database\Seeders\CardSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Feature\Friends\Concerns\BuildsInvitations;
use Tests\Feature\Match\Concerns\BuildsMatchTables;
use Tests\TestCase;

/**
 * El fin de una partida entre amigos (v0.3/10, CAP18-F03, ADR-0008, GAP-042, GAP-059, GAP-060, GAP-061): cada uno ve su resultado, queda en el
 * historial de los dos con el nick del rival, no da recompensas ni cuenta contra la IA, el perfil lo cuenta aparte y la revancha
 * es una invitación nueva con las reglas de CAP18-F01. Todo corre con el Node real. Pendiente de integración: Reverb y dos navegadores.
 */
class FriendMatchResultTest extends TestCase
{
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

    /** @return array{0: GameMatch, 1: User, 2: User} partida en curso; el anfitrión es el canal 0 y el invitado el 1 */
    private function friendMatch(): array
    {
        [$a, $b] = [$this->player(), $this->player()];
        $match = app(FriendMatchStarter::class)->start($a, $a->selectedDeck, $b, $b->selectedDeck, $this->invitationBetween($a, $b));

        MatchInvitation::query()->delete(); // la que arma la partida no es la de la revancha: los tests cuentan solo las nuevas

        return [$match->fresh(), $a, $b];
    }

    /** Termina la partida por la acción real de `$winnerChannel`: remata a los viewers del rival con un creador listo. */
    private function finish(GameMatch $match, User $host, User $guest, int $winnerChannel): GameMatch
    {
        $state = $match->state;
        $state['nextUid'] = 1000;
        $state['cur'] = $winnerChannel;
        $state['channels'][$winnerChannel]['board'] = [$this->unit(901, 'streamer', 5, 5)];
        $state['channels'][1 - $winnerChannel]['board'] = [];
        $state['channels'][1 - $winnerChannel]['viewers'] = 3;
        $match->state = $state;
        $engine = app(MatchEngine::class);
        $match->last_response = ['seq' => 0, 'actor' => 0, 'channels' => [
            0 => ['seq' => 0, 'events' => [], 'over' => null] + $engine->view($match->catalog_snapshot, $state, 0),
            1 => ['seq' => 0, 'events' => [], 'over' => null] + $engine->view($match->catalog_snapshot, $state, 1),
        ]];
        $match->save();

        $this->act($winnerChannel === 0 ? $host : $guest, $match, 1, ['type' => 'attack', 'attacker' => 901, 'target' => 'face'])->assertOk();

        return $match->fresh();
    }

    /** @return array<string, array{0: int}> */
    public static function winners(): array
    {
        return ['gana el anfitrión (canal 0)' => [0], 'gana el invitado (canal 1)' => [1]];
    }

    #[DataProvider('winners')]
    public function test_cap18_f03_ac01_partida_entre_amigos_no_da_recompensas(int $winner): void
    {
        [$match, $a, $b] = $this->friendMatch();
        $before = [$a->fresh()->only(['xp', 'coins']), $b->fresh()->only(['xp', 'coins'])];

        $finished = $this->finish($match, $a, $b, $winner);

        $this->assertSame(MatchStatus::Finished, $finished->status);
        $this->assertSame($before, [$a->fresh()->only(['xp', 'coins']), $b->fresh()->only(['xp', 'coins'])]);
        $this->assertSame(0, (int) $finished->xp);
        $this->assertSame(0, (int) $finished->reward_coins);
        $this->assertSame(0, DB::table('achievement_user')->count());
        $this->assertSame(0, GameMatch::valid()->count());
        // No cuenta contra la IA: ni el récord total del menú ni el de ninguna dificultad, de ninguno de los dos.
        foreach ([$a, $b] as $player) {
            $this->actingAs($player)->get('/menu')->assertInertia(fn ($page) => $page
                ->where('record.wins', 0)->where('record.losses', 0)
                ->where('recordByDifficulty.normal.wins', 0)->where('recordByDifficulty.normal.losses', 0));
            $this->assertSame(['wins' => 0, 'losses' => 0], app(DifficultyRecord::class)->for($player)['normal']);
        }
        // Y sí cuenta aparte, contra amigos.
        $this->assertSame(['wins' => $winner === 0 ? 1 : 0, 'losses' => $winner === 0 ? 0 : 1], app(FriendMatchHistory::class)->record($a));
        $this->assertSame(['wins' => $winner === 1 ? 1 : 0, 'losses' => $winner === 1 ? 0 : 1], app(FriendMatchHistory::class)->record($b));
    }

    #[DataProvider('winners')]
    public function test_cap18_f03_ac01_resultado_para_los_dos_historial_y_sin_recompensas(int $winner): void
    {
        [$match, $a, $b] = $this->friendMatch();
        $finished = $this->finish($match, $a, $b, $winner);
        [$mine, $theirs] = $winner === 0 ? ['win', 'lose'] : ['lose', 'win'];

        // Pantalla de fin: cada uno ve el SUYO (GAP-042) y el nick de su rival, sin monedas, XP ni logros.
        $this->actingAs($a)->get("/partidas/{$match->id}")->assertInertia(fn ($page) => $page
            ->where('view.over', $mine)->where('rivalNick', $b->nick)->where('reward', null)->where('xp', null)->where('levelUp', null)->where('achievements', []));
        $this->actingAs($b)->get("/partidas/{$match->id}")->assertInertia(fn ($page) => $page
            ->where('view.over', $theirs)->where('rivalNick', $a->nick)->where('reward', null)->where('xp', null)->where('levelUp', null)->where('achievements', []));

        // Historial de los dos: el nick del RIVAL y el resultado invertido para quien mira.
        $history = app(FriendMatchHistory::class);
        $this->assertSame([['rival' => $b->nick, 'result' => $mine]], array_map(fn ($e) => ['rival' => $e['rival'], 'result' => $e['result']], $history->for($a)));
        $this->assertSame([['rival' => $a->nick, 'result' => $theirs]], array_map(fn ($e) => ['rival' => $e['rival'], 'result' => $e['result']], $history->for($b)));
        $this->assertSame($finished->turns, $history->for($a)[0]['turns']);
        // Información oculta: solo fecha, rival, resultado y turnos; nada del estado, la semilla ni las manos.
        $this->assertSame(['played_at', 'result', 'rival', 'turns'], $this->sorted(array_keys($history->for($b)[0])));
        $this->assertSame($finished->result, $winner === 0 ? 'win' : 'lose', 'En la fila se guarda el resultado del canal 0 (GAP-042).');
    }

    /** @param array<int, string> $keys */
    private function sorted(array $keys): array
    {
        sort($keys);

        return $keys;
    }

    public function test_cap18_f03_ac01_empate_no_se_invierte_y_solo_cuenta_las_terminadas_entre_amigos(): void
    {
        [$a, $b] = [$this->player(), $this->player()];
        $row = fn (array $over) => GameMatch::forceCreate($over + [
            'user_id' => $a->id, 'opponent_id' => $b->id, 'mode' => 'friend', 'status' => 'finished', 'difficulty' => 'normal',
            'turns' => 7, 'seed' => (string) random_int(1, 1_000_000_000), 'last_response' => json_encode(['x' => 1]), 'finished_at' => now(),
        ]);
        $row(['result' => 'draw']);
        $row(['result' => 'win']);
        $row(['result' => 'win', 'status' => 'started']);   // en curso: no cuenta
        $row(['result' => 'win', 'status' => 'abandoned']); // abandonada: no cuenta
        $row(['result' => 'win', 'mode' => 'single', 'opponent_id' => null]); // contra la IA: no es de amigos
        $row(['result' => 'lose', 'user_id' => $b->id, 'opponent_id' => $a->id]); // yo, el invitado de esta: gané

        $history = app(FriendMatchHistory::class);
        $this->assertSame(['wins' => 2, 'losses' => 0], $history->record($a));
        $this->assertSame(['wins' => 0, 'losses' => 2], $history->record($b));
        $this->assertSame(['draw', 'win', 'win'], array_column($history->for($a), 'result') === [] ? [] : $this->sorted(array_column($history->for($a), 'result')));
        $this->assertCount(3, $history->for($a), 'Solo las terminadas entre amigos, de las dos formas.');
    }

    #[DataProvider('winners')]
    public function test_cap18_f03_ac02_perfil_muestra_vd_contra_amigos_aparte(int $winner): void
    {
        [$match, $a, $b] = $this->friendMatch();
        $this->finish($match, $a, $b, $winner);
        $spy = User::factory()->create();

        $expect = fn (int $wins, int $losses) => fn ($page) => $page
            ->where('profile.friend_record', ['wins' => $wins, 'losses' => $losses])
            ->where('profile.record.normal', ['wins' => 0, 'losses' => 0]);
        $this->actingAs($spy)->get("/jugadores/{$a->nick}")->assertInertia($expect($winner === 0 ? 1 : 0, $winner === 0 ? 0 : 1));
        $this->actingAs($spy)->get("/jugadores/{$b->nick}")->assertInertia($expect($winner === 1 ? 1 : 0, $winner === 1 ? 0 : 1));

        // Nada más: ni el rival ni el detalle de las partidas salen en el perfil de otro.
        $body = html_entity_decode($this->actingAs($spy)->get("/jugadores/{$a->nick}")->getContent());
        $this->assertStringNotContainsString($b->nick, $body);
    }

    private function finishedMatch(int $winner = 0): array
    {
        [$match, $a, $b] = $this->friendMatch();

        return [$this->finish($match, $a, $b, $winner), $a, $b];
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

    public function test_gap_061_borrar_la_cuenta_del_invitado_borra_la_partida_del_anfitrion_decision_documentada(): void
    {
        [$match, $a, $b] = $this->finishedMatch();

        $b->delete();

        // `cascadeOnDelete` de `opponent_id` (GAP-043) se mantiene: ver GAP-061. Quien se queda no conserva la partida.
        $this->assertNull(GameMatch::find($match->id));
        $this->assertSame([], app(FriendMatchHistory::class)->for($a));
        $this->assertSame(['wins' => 0, 'losses' => 0], app(FriendMatchHistory::class)->record($a));
    }
}
