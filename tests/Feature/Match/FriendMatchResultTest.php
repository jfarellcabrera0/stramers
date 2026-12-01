<?php

namespace Tests\Feature\Match;

use App\Enums\MatchStatus;
use App\Models\GameMatch;
use App\Models\User;
use App\Services\DifficultyRecord;
use App\Services\FriendMatchHistory;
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
 * El fin de una partida entre amigos (v0.3/10, CAP18-F03, ADR-0008, GAP-042, GAP-059, GAP-060, GAP-061): cada uno ve su resultado, queda en el
 * historial de los dos con el nick del rival, no da recompensas ni cuenta contra la IA, el perfil lo cuenta aparte y la revancha
 * es una invitación nueva con las reglas de CAP18-F01. Todo corre con el Node real. Pendiente de integración: Reverb y dos navegadores.
 */
class FriendMatchResultTest extends TestCase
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
        $this->assertSame(['draw', 'win', 'win'], $this->sorted(array_column($history->for($a), 'result')));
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
