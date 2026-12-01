<?php

namespace Tests\Feature\Match;

use App\Actions\Jetstream\DeleteUser;
use App\Enums\MatchMode;
use App\Enums\MatchStatus;
use App\Models\CoinTransaction;
use App\Models\GameMatch;
use App\Models\User;
use App\Services\FriendMatchHistory;
use App\Services\MatchLifecycle;
use Database\Seeders\CardSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Feature\Friends\Concerns\BuildsInvitations;
use Tests\Feature\Match\Concerns\BuildsFriendMatches;
use Tests\Feature\Match\Concerns\BuildsMatchTables;
use Tests\TestCase;

/**
 * Borrar la cuenta de un jugador (v0.3.1/01, CAP18-F03-AC04, GAP-061, GAP-043): sus partidas contra la IA se borran, las partidas
 * entre amigos se conservan para el otro jugador con el rival como «Jugador eliminado» (`user_id` y `opponent_id` son `nullOnDelete`),
 * una en curso termina por abandono antes del borrado, y de una partida con un lado borrado no hay revancha. Todo con el Node real.
 * Pendiente de integración: Reverb y dos navegadores.
 */
class DeletedRivalTest extends TestCase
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

    private function deleteAccount(User $user): void
    {
        app(DeleteUser::class)->delete($user);
    }

    /** @return array<string, array{0: bool}> true: borra el anfitrión (canal 0); false: borra el invitado (canal 1) */
    public static function sides(): array
    {
        return ['borra el anfitrión' => [true], 'borra el invitado' => [false]];
    }

    #[DataProvider('sides')]
    public function test_ca_p18_f03_a_c04_borrar_cuenta_conserva_la_partida_del_otro(bool $hostDeletes): void
    {
        [$match, $host, $guest] = $this->finishedMatch(0); // gana el anfitrión (canal 0)
        [$gone, $stays] = $hostDeletes ? [$host, $guest] : [$guest, $host];

        $this->deleteAccount($gone);

        $kept = GameMatch::findOrFail($match->id);
        $this->assertSame(MatchStatus::Finished, $kept->status);
        $this->assertSame($hostDeletes ? [null, $stays->id] : [$stays->id, null], [$kept->user_id, $kept->opponent_id]);
        // El historial del que se queda sigue ahí, con el rival como «Jugador eliminado» (sin su nick) y el resultado bien invertido.
        $history = app(FriendMatchHistory::class)->for($stays);
        $this->assertCount(1, $history);
        $this->assertSame('Jugador eliminado', $history[0]['rival']);
        $this->assertTrue($history[0]['rival_deleted']);
        $this->assertSame($hostDeletes ? 'lose' : 'win', $history[0]['result']);
        $this->assertStringNotContainsString($gone->nick, json_encode($history));
        // Y sigue contando en sus victorias y derrotas contra amigos.
        $this->assertSame($hostDeletes ? ['wins' => 0, 'losses' => 1] : ['wins' => 1, 'losses' => 0], app(FriendMatchHistory::class)->record($stays));
        $this->assertSame($hostDeletes ? 'lose' : 'win', $kept->resultFor($stays));
        $this->assertNull($kept->resultFor($gone));
        // En el perfil público del que se queda (visto por un tercero) y en su pantalla de fin.
        $spy = $this->player();
        $this->actingAs($spy)->get("/jugadores/{$stays->nick}")->assertOk()->assertInertia(fn ($page) => $page
            ->where('profile.friend_record', $hostDeletes ? ['wins' => 0, 'losses' => 1] : ['wins' => 1, 'losses' => 0]));
        $this->actingAs($stays)->get("/partidas/{$match->id}")->assertOk()->assertInertia(fn ($page) => $page
            ->where('friend', true)->where('rivalNick', 'Jugador eliminado')->where('rivalDeleted', true)
            ->where('channel', $hostDeletes ? 1 : 0)->where('view.over', $hostDeletes ? 'lose' : 'win'));
        // Un tercero no la ve, y tampoco quien la borró (ya no existe).
        $this->actingAs($spy)->get("/partidas/{$match->id}")->assertNotFound();
    }

    #[DataProvider('sides')]
    public function test_ca_p18_f03_a_c04_el_borrado_no_toca_ni_expone_datos_del_otro_jugador(bool $hostDeletes): void
    {
        [$match, $host, $guest] = $this->finishedMatch(0);
        [$gone, $stays] = $hostDeletes ? [$host, $guest] : [$guest, $host];
        $ownDeck = $stays->selectedDeck;
        $before = $stays->fresh()->only(['nick', 'email', 'coins', 'xp', 'selected_deck_id']);
        $cards = DB::table('card_user')->where('user_id', $stays->id)->count();

        $this->deleteAccount($gone);

        $this->assertSame($before, $stays->fresh()->only(['nick', 'email', 'coins', 'xp', 'selected_deck_id']));
        $this->assertNotNull($ownDeck->fresh());
        $this->assertSame($cards, DB::table('card_user')->where('user_id', $stays->id)->count());
        $this->assertNull(User::find($gone->id));
        // Lo que ve quien se queda no trae al borrado: ni su nick, ni su id, ni sus mazos.
        $page = html_entity_decode($this->actingAs($stays)->get("/partidas/{$match->id}")->getContent());
        $this->assertStringNotContainsString($gone->nick, $page);
        $this->assertStringNotContainsString($gone->email, $page);
    }

    public function test_borrar_cuenta_borra_sus_partidas_contra_la_ia(): void
    {
        $user = $this->player();
        $other = $this->player();
        $own = $this->start($user);
        $theirs = $this->start($other);

        $this->deleteAccount($user);

        $this->assertNull(GameMatch::find($own->id));
        $this->assertNotNull(GameMatch::find($theirs->id), 'La partida de otro jugador contra la IA no se toca.');
        $this->assertSame(0, GameMatch::where('mode', MatchMode::Single->value)->whereNull('user_id')->count());
    }

    #[DataProvider('sides')]
    public function test_partida_started_termina_por_abandono_al_borrar_la_cuenta(bool $hostDeletes): void
    {
        [$match, $host, $guest] = $this->friendMatch();
        [$gone, $stays] = $hostDeletes ? [$host, $guest] : [$guest, $host];
        $coins = CoinTransaction::count();
        $xp = $stays->fresh()->xp;

        $this->deleteAccount($gone);

        $kept = GameMatch::findOrFail($match->id);
        $this->assertSame(MatchStatus::Finished, $kept->status);
        $this->assertSame('forfeit', $kept->last_response['channels'][$hostDeletes ? 1 : 0]['view']['overReason']);
        // Gana quien se queda; sin monedas, XP ni logros (ADR-0008).
        $this->assertSame('win', $kept->resultFor($stays));
        $this->assertSame($coins, CoinTransaction::count());
        $this->assertSame($xp, $stays->fresh()->xp);
        $this->assertSame(0, DB::table('achievement_user')->count());
        $this->assertNull(app(MatchLifecycle::class)->current($stays), '«Continuar partida» ya no le lleva a ella.');
        $this->assertSame(['wins' => 1, 'losses' => 0], app(FriendMatchHistory::class)->record($stays));
    }

    public function test_partida_started_que_no_se_puede_terminar_queda_abandonada_y_no_se_retoma(): void
    {
        [$match, $host, $guest] = $this->friendMatch();
        GameMatch::whereKey($match->id)->update(['last_response' => null]); // sin estado para el motor: el abandono no puede cerrarla

        $this->deleteAccount($host);

        $this->assertSame(MatchStatus::Abandoned, $match->fresh()->status);
        $this->assertNull(app(MatchLifecycle::class)->current($guest));
        $this->actingAs($guest)->get("/partidas/{$match->id}")->assertNotFound();
        $this->assertSame([], app(FriendMatchHistory::class)->for($guest));
    }

    public function test_ca_p18_f03_a_c04_una_partida_entre_amigos_con_los_dos_lados_borrados_se_borra(): void
    {
        [$match, $host, $guest] = $this->finishedMatch();

        $this->deleteAccount($host);
        $this->assertNotNull(GameMatch::find($match->id));
        $this->deleteAccount($guest);

        $this->assertNull(GameMatch::find($match->id));
    }

    #[DataProvider('sides')]
    public function test_ca_p18_f03_a_c04_la_revancha_contra_un_jugador_eliminado_falla_con_motivo(bool $hostDeletes): void
    {
        [$match, $host, $guest] = $this->finishedMatch();
        [$gone, $stays] = $hostDeletes ? [$host, $guest] : [$guest, $host];
        $this->deleteAccount($gone);

        $this->actingAs($stays)->from("/partidas/{$match->id}")->post("/partidas/{$match->id}/revancha")
            ->assertSessionHasErrors(['invitation' => 'Jugador eliminado: no se puede pedir la revancha']);
        $this->assertSame(0, DB::table('match_invitations')->count());
    }

    public function test_ca_p18_f03_a_c04_el_resultado_se_invierte_bien_con_el_rival_nulo(): void
    {
        [$match, $host, $guest] = $this->finishedMatch(1); // gana el invitado

        $this->deleteAccount($host);
        $kept = GameMatch::findOrFail($match->id);

        $this->assertSame(1, $kept->channelOf($guest));
        $this->assertNull($kept->channelOf($host));
        $this->assertSame('win', $kept->resultFor($guest));
        $this->assertNull($kept->resultFor($this->player()), 'Un tercero no tiene resultado en ella.');
    }

    public function test_ca_p18_f03_a_c04_borrar_la_cuenta_por_la_ruta_de_jetstream_conserva_la_partida_del_otro(): void
    {
        [$match, $host, $guest] = $this->finishedMatch();

        $this->actingAs($guest)->delete('/user', ['password' => 'password']);

        $this->assertNull(User::find($guest->id));
        $this->assertSame([$host->id, null], [GameMatch::findOrFail($match->id)->user_id, GameMatch::findOrFail($match->id)->opponent_id]);
    }

    public function test_ca_p18_f03_a_c04_la_migracion_va_y_vuelve_sin_perder_las_partidas_con_los_dos_lados(): void
    {
        [$match] = $this->finishedMatch();
        $migration = require database_path('migrations/2026_12_02_100000_keep_friend_matches_on_user_delete.php');
        $host = GameMatch::findOrFail($match->id)->user;

        $migration->down(); // esquema anterior: la cuenta borrada arrastra la partida (cascada)
        $this->assertNotNull(GameMatch::find($match->id));
        $host->delete();
        $this->assertNull(GameMatch::find($match->id));

        $migration->up(); // y de nuevo con nullOnDelete
        [$kept, , $guest] = $this->finishedMatch();
        GameMatch::findOrFail($kept->id)->user->delete();
        $this->assertNull(GameMatch::findOrFail($kept->id)->user_id);
        $this->assertSame($guest->id, GameMatch::findOrFail($kept->id)->opponent_id);
    }
}
