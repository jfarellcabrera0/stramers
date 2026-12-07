<?php

namespace Tests\Feature\Match;

use App\Actions\Jetstream\DeleteUser;
use App\Enums\MatchStatus;
use App\Events\MatchAdvanced;
use App\Events\RivalPresenceChanged;
use App\Jobs\ForfeitIfAway;
use App\Models\GameMatch;
use App\Services\FriendMatchHistory;
use App\Services\FriendMatchStarter;
use App\Services\MatchEngine;
use App\Services\MatchForfeit;
use App\Services\TurnTimeouts;
use Database\Seeders\CardSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Queue;
use Tests\Feature\Friends\Concerns\BuildsInvitations;
use Tests\Feature\Match\Concerns\BuildsFriendMatches;
use Tests\Feature\Match\Concerns\BuildsMatchTables;
use Tests\TestCase;

/**
 * Borrado de cuenta (v0.3.1/01, CAP18-F03-AC04, GAP-063): carreras con el cierre por abandono, caducidad, las guardas de las
 * partidas `started` con un lado nulo, la migración y `valid()`. Con el Node real. Sin procesos concurrentes reales: las
 * carreras se simulan con una subclase de `MatchForfeit`.
 */
class DeletedRivalRobustnessTest extends TestCase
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
    }

    protected function tearDown(): void
    {
        $this->travelBack();
        parent::tearDown();
    }

    /** `MatchForfeit` que ejecuta `$hook` en cada llamada a `forfeit()` y devuelve lo que diga (null: sigue con el real). */
    private function forfeitWith(callable $hook): void
    {
        $this->app->bind(MatchForfeit::class, fn () => new class(app(MatchEngine::class), $hook) extends MatchForfeit
        {
            public int $calls = 0;

            public function __construct(MatchEngine $engine, private $hook)
            {
                parent::__construct($engine);
            }

            public function forfeit(GameMatch $match, int $loser, array $where = []): bool
            {
                $this->calls++;

                return ($this->hook)($this->calls, fn () => parent::forfeit($match, $loser, $where), $match);
            }
        });
    }

    public function test_ca_p18_f03_a_c04_una_partida_creada_tras_el_cierre_nunca_queda_started_con_un_lado_nulo(): void
    {
        [$first, $host, $guest] = $this->friendMatch();
        $third = $this->player();
        $second = null;
        $this->forfeitWith(function (int $call, callable $real) use ($host, $third, &$second) {
            $closed = $real();
            // Justo después del cierre «aparece» otra partida del que borra (aceptar una invitación a la vez).
            $second = app(FriendMatchStarter::class)->start($third, $third->selectedDeck, $host, $host->selectedDeck, $this->invitationBetween($third, $host));

            return $closed;
        });

        app(DeleteUser::class)->delete($host);

        $this->assertSame(MatchStatus::Finished, $first->fresh()->status);
        $late = GameMatch::findOrFail($second->id);
        $this->assertNotSame(MatchStatus::Started, $late->status);
        $this->assertNull($late->opponent_id);
        $this->assertSame(0, GameMatch::where('status', 'started')->count());
        $this->assertSame(['wins' => 1, 'losses' => 0], app(FriendMatchHistory::class)->record($guest));
    }

    public function test_ca_p18_f03_a_c04_si_cambia_el_seq_se_reintenta_y_gana_quien_se_queda(): void
    {
        [$match, $host, $guest] = $this->friendMatch();
        $calls = 0;
        $this->forfeitWith(function (int $call, callable $real, GameMatch $m) use (&$calls) {
            $calls = $call;
            if ($call === 1) { // la acción del rival (o el tiempo de turno) se adelanta entre la lectura y el UPDATE
                GameMatch::whereKey($m->id)->increment('seq');

                return false;
            }

            return $real();
        });

        app(DeleteUser::class)->delete($host);

        $kept = $match->fresh();
        $this->assertSame(2, $calls);
        $this->assertSame(MatchStatus::Finished, $kept->status);
        $this->assertSame('win', $kept->resultFor($guest));
        $this->assertSame('forfeit', $kept->last_response['channels'][1]['view']['overReason']);
    }

    public function test_ca_p18_f03_a_c04_las_started_de_mas_de_24_horas_caducan_en_vez_de_cerrarse_por_abandono(): void
    {
        [$match, $host, $guest] = $this->friendMatch();
        GameMatch::whereKey($match->id)->update(['created_at' => now()->subHours(25)]);

        app(DeleteUser::class)->delete($host);

        $kept = $match->fresh();
        $this->assertSame(MatchStatus::Abandoned, $kept->status);
        $this->assertNull($kept->result);
        $this->assertSame(['wins' => 0, 'losses' => 0], app(FriendMatchHistory::class)->record($guest));
    }

    /** Partida `started` con el anfitrión borrado a mano: lo que dejaría un borrado que no cerrase la partida. */
    private function orphan(int $nullChannel = 1): array
    {
        [$match, $host, $guest] = $this->friendMatch();
        GameMatch::whereKey($match->id)->update($nullChannel === 1 ? ['opponent_id' => null] : ['user_id' => null]);

        return [$match->fresh(), $nullChannel === 1 ? $host : $guest];
    }

    public function test_ca_p18_f03_a_c04_la_presencia_cierra_una_partida_con_un_lado_nulo_sin_avisar_a_nadie_nulo(): void
    {
        Event::fake([MatchAdvanced::class, RivalPresenceChanged::class]);
        Queue::fake();
        Exceptions::fake();
        [$match] = $this->orphan();
        $start = now()->startOfSecond();

        $this->travelTo($start->copy()->addSeconds(100));
        $this->artisan('matches:check-presence')->assertSuccessful(); // marca ausente al anfitrión: avisaría al canal 1, nulo
        $this->travelTo($start->copy()->addSeconds(100 + 121));
        $this->artisan('matches:check-presence')->assertSuccessful(); // lo cierra: ganaría el canal 1, nulo

        $this->assertSame(MatchStatus::Finished, $match->fresh()->status);
        Event::assertNothingDispatched();
        Exceptions::assertNothingReported();
    }

    public function test_ca_p18_f03_a_c04_el_trabajo_de_abandono_gana_el_que_se_queda_y_solo_a_el_se_le_avisa(): void
    {
        Event::fake([MatchAdvanced::class]);
        Exceptions::fake();
        [$match, $host] = $this->orphan(); // el invitado (canal 1) ya no existe
        GameMatch::whereKey($match->id)->update(['away_channel' => 1, 'away_since' => now()->subSeconds(130)]);

        (new ForfeitIfAway($match->id, 1, $match->fresh()->away_since->getTimestamp()))->handle(app(MatchForfeit::class));

        $this->assertSame('win', $match->fresh()->resultFor($host));
        Event::assertDispatchedTimes(MatchAdvanced::class, 1);
        Event::assertDispatched(MatchAdvanced::class, fn ($e) => $e->toId === $host->id);
        Exceptions::assertNothingReported();
    }

    public function test_ca_p18_f03_a_c04_el_tiempo_de_turno_agotado_de_un_lado_nulo_da_la_victoria_al_que_se_queda(): void
    {
        Event::fake([MatchAdvanced::class]);
        Exceptions::fake();
        [$match, $host, $guest] = $this->friendMatch();
        $active = $match->state['cur'] === 0 ? $host : $guest;
        $stays = $active->is($host) ? $guest : $host;
        GameMatch::whereKey($match->id)->update([$active->is($host) ? 'user_id' : 'opponent_id' => null, 'timeouts_'.$match->channelOf($active) => 2, 'turn_ends_at' => now()->subSeconds(5)]);

        app(TurnTimeouts::class)->expire($match->id);

        $this->assertSame('win', $match->fresh()->resultFor($stays));
        Event::assertDispatchedTimes(MatchAdvanced::class, 1);
        Event::assertDispatched(MatchAdvanced::class, fn ($e) => $e->toId === $stays->id);
        Exceptions::assertNothingReported();
    }

    public function test_ca_p18_f03_a_c04_un_borrado_directo_no_deja_partidas_validas_sin_dueno(): void
    {
        $user = $this->player();
        $this->actingAs($user)->post('/partidas')->assertRedirect();
        GameMatch::query()->update(['status' => 'finished', 'result' => 'win', 'turns' => 5, 'finished_at' => now()]);
        $this->assertSame(1, GameMatch::valid()->count());

        $user->delete(); // sin pasar por DeleteUser (GAP-063): la fila queda con `user_id` nulo

        $this->assertSame(1, GameMatch::count());
        $this->assertSame(0, GameMatch::valid()->count(), 'Sin dueño no cuenta para nadie.');
    }

    public function test_ca_p18_f03_a_c04_la_migracion_down_borra_las_partidas_con_lado_nulo_y_vuelve_a_not_null(): void
    {
        [$friend, $host, $guest] = $this->friendMatch();
        $ai = $this->start($this->player());
        GameMatch::whereKey($friend->id)->update(['opponent_id' => null]);
        GameMatch::whereKey($ai->id)->update(['user_id' => null]);
        $migration = require database_path('migrations/2026_12_02_100000_keep_friend_matches_on_user_delete.php');

        $migration->down();

        $this->assertSame(0, GameMatch::count());
        $this->expectException(QueryException::class); // el esquema anterior exige dueño
        DB::table('matches')->insert(['user_id' => null, 'seed' => 'a', 'status' => 'started', 'difficulty' => 'normal', 'created_at' => now()]);
    }

    public function test_ca_p18_f03_a_c04_una_invitacion_con_partida_sigue_enlazada_tras_down_y_up(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            // SQLite recrea `matches` al cambiar una clave foránea y, con las claves activas, soltar la tabla vieja aplica el
            // `nullOnDelete` de `match_invitations.match_id` (PRAGMA foreign_keys no se puede cambiar dentro de la transacción de la
            // migración). Solo afecta a una base SQLite local con datos; producción es Postgres (OT-004), donde este test sí corre.
            $this->markTestSkipped('SQLite recrea la tabla y anula match_invitations.match_id (artefacto de SQLite, ver GAP-063).');
        }
        [$match, $host, $guest] = $this->friendMatch();
        $invitation = $this->invitationBetween($host, $guest, befriend: false);
        DB::table('match_invitations')->where('id', $invitation->id)->update(['match_id' => $match->id]);
        $migration = require database_path('migrations/2026_12_02_100000_keep_friend_matches_on_user_delete.php');

        $migration->down();
        $migration->up();

        $this->assertSame($match->id, (int) DB::table('match_invitations')->where('id', $invitation->id)->value('match_id'));
    }
}
