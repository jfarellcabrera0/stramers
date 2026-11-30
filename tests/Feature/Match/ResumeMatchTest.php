<?php

namespace Tests\Feature\Match;

use App\Enums\MatchStatus;
use App\Models\CoinTransaction;
use App\Models\GameMatch;
use App\Models\User;
use App\Services\MatchLifecycle;
use App\Services\StarterKit;
use Database\Seeders\CardSeeder;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Retomar y abandonar partidas (v0.2/03). Usa el Node real de v0.2/01 y 02: no hay dobles de test.
 */
class ResumeMatchTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CardSeeder::class);
    }

    private function player(): User
    {
        $user = User::factory()->create();
        app(StarterKit::class)->grant($user);

        return $user->fresh();
    }

    private function start(User $user): GameMatch
    {
        $this->actingAs($user)->post('/partidas')->assertRedirect();

        return GameMatch::where('user_id', $user->id)->latest('id')->firstOrFail();
    }

    private function endTurn(User $user, GameMatch $match, int $seq)
    {
        return $this->actingAs($user)->postJson("/partidas/{$match->id}/acciones", ['seq' => $seq, 'action' => ['type' => 'endTurn']]);
    }

    /** @return array<string, mixed> */
    private function props(User $user, string $url): array
    {
        $props = [];
        $this->actingAs($user)->get($url)->assertOk()->assertInertia(function ($page) use (&$props) {
            $props = $page->toArray()['props'];
        });

        return $props;
    }

    private function age(GameMatch $match, int $hours): void
    {
        DB::table('matches')->where('id', $match->id)->update(['created_at' => now()->subHours($hours)]);
    }

    public function test_ca_p11_f01_a_c10_recargar_retoma_mismo_punto(): void
    {
        $user = $this->player();
        $match = $this->start($user);
        $this->endTurn($user, $match, 1)->assertOk();
        $last = $match->fresh()->last_response;

        $props = $this->props($user, "/partidas/{$match->id}");

        $this->assertSame($match->id, $props['matchId']);
        $this->assertSame(1, $props['seq']);
        $this->assertSame($last['view'], $props['view']);
        $this->assertSame($last['legalActions'], $props['legalActions']);
        $this->assertSame([], $props['events'], 'Los eventos ya animados no se repiten.');
        $this->assertSame($last, $match->fresh()->last_response, 'Recargar no cambia la partida.');
    }

    public function test_ca_p11_f01_a_c10_recargar_o_jugar_retoma_misma_partida_y_punto(): void
    {
        $user = $this->player();
        $match = $this->start($user);
        $this->endTurn($user, $match, 1)->assertOk();

        $this->actingAs($user)->post('/partidas')->assertRedirect(route('match.show', $match));
        $this->assertSame(1, GameMatch::where('user_id', $user->id)->count(), 'Una sola partida en curso por jugador (OT-007).');
        $this->assertSame(1, $match->fresh()->seq);

        $this->assertSame($match->id, $this->props($user, '/menu')['currentMatch']);
    }

    public function test_ca_p11_f01_a_c10_sin_partida_en_curso_el_menu_no_ofrece_continuar_y_jugar_crea_una(): void
    {
        $user = $this->player();

        $this->assertNull($this->props($user, '/menu')['currentMatch']);

        $this->actingAs($user)->post('/partidas')->assertRedirect();
        $this->assertSame(1, GameMatch::count());
    }

    public function test_ca_p11_f01_a_c10_la_partida_en_curso_de_otro_jugador_no_se_retoma(): void
    {
        $this->start($this->player());
        $user = $this->player();

        $this->assertNull($this->props($user, '/menu')['currentMatch']);
        $this->actingAs($user)->post('/partidas')->assertRedirect();
        $this->assertSame(1, GameMatch::where('user_id', $user->id)->count());
        $this->assertSame(2, GameMatch::count());
    }

    public function test_ca_p11_f01_a_c10_terminada_no_se_retoma_y_jugar_crea_una_nueva(): void
    {
        $user = $this->player();
        $match = $this->start($user);
        DB::table('matches')->where('id', $match->id)->update(['status' => 'finished', 'result' => 'win', 'turns' => 3]);

        $this->assertNull($this->props($user, '/menu')['currentMatch']);
        $this->actingAs($user)->post('/partidas')->assertRedirect();
        $this->assertSame(2, GameMatch::where('user_id', $user->id)->count());
    }

    public function test_ca_p11_f01_a_c05_started_de_mas_de_24h_pasa_a_abandoned_y_no_cuenta(): void
    {
        $this->travelTo(now()->startOfSecond()); // reloj congelado: el umbral se mide al minuto
        $userOld = $this->player();
        $old = $this->start($userOld);
        $userEdge = $this->player();
        $edge = $this->start($userEdge);
        $exact = $this->start($this->player());
        DB::table('matches')->where('id', $exact->id)->update(['created_at' => now()->subHours(24)]);
        DB::table('matches')->where('id', $old->id)->update(['created_at' => now()->subHours(24)->subMinute()]);
        DB::table('matches')->where('id', $edge->id)->update(['created_at' => now()->subHours(24)->addMinute()]);

        $this->artisan('matches:abandon-stale')->assertSuccessful();

        $this->assertSame(MatchStatus::Abandoned, $old->fresh()->status, '24 h + 1 min: abandonada.');
        $this->assertSame(MatchStatus::Abandoned, $exact->fresh()->status, 'A las 24 h exactas ya caducó.');
        $this->assertSame(MatchStatus::Started, $edge->fresh()->status, '24 h - 1 min: sigue en curso.');
        $this->assertSame($edge->id, app(MatchLifecycle::class)->current($userEdge)?->id);
        $this->assertSame($edge->id, $this->props($userEdge, '/menu')['currentMatch']);

        $props = $this->props($userOld, '/menu');
        $this->assertSame(['wins' => 0, 'losses' => 0], $props['record']);
        $this->assertNull($props['currentMatch']);
    }

    public function test_ca_p11_f01_a_c05_jugar_con_una_caducada_la_abandona_y_crea_otra(): void
    {
        $user = $this->player();
        $old = $this->start($user);
        $this->age($old, 25);

        $this->actingAs($user)->post('/partidas')->assertRedirect();

        $this->assertSame(MatchStatus::Abandoned, $old->fresh()->status);
        $new = GameMatch::where('user_id', $user->id)->where('id', '!=', $old->id)->sole();
        $this->assertSame(MatchStatus::Started, $new->status);
        $this->assertSame($new->id, $this->props($user, '/menu')['currentMatch']);
    }

    public function test_ca_p11_f01_a_c05_una_caducada_sin_marcar_no_se_retoma_ni_se_termina(): void
    {
        $user = $this->player();
        $match = $this->start($user);
        $this->age($match, 25); // la tarea programada aún no ha corrido

        $this->actingAs($user)->get("/partidas/{$match->id}")->assertNotFound();
        $this->assertSame(MatchStatus::Abandoned, $match->fresh()->status);

        $second = $this->start($this->player());
        $this->age($second, 25);
        $owner = User::findOrFail($second->user_id);
        $this->endTurn($owner, $second, 1)->assertStatus(409)->assertJsonPath('error', 'match_not_active');
        $this->assertSame(MatchStatus::Abandoned, $second->fresh()->status);
        $this->assertSame([0, null], [$second->fresh()->seq, $second->fresh()->result]);
        $this->assertSame(['wins' => 0, 'losses' => 0], $this->props($owner, '/menu')['record']);
    }

    public function test_ca_p11_f01_a_c05_abandonada_no_actua_ni_se_abre(): void
    {
        $user = $this->player();
        $match = $this->start($user);
        $this->age($match, 30);
        $this->artisan('matches:abandon-stale')->assertSuccessful();

        $this->actingAs($user)->get("/partidas/{$match->id}")->assertNotFound();
        $this->endTurn($user, $match, 1)->assertStatus(409);
        $this->assertSame(MatchStatus::Abandoned, $match->fresh()->status);
    }

    /** Guarda futura: hoy nada reparte monedas al terminar; v0.2/04 (Progression) debe mantener esto para abandonadas. */
    public function test_ca_p11_f01_a_c05_abandonada_no_da_monedas(): void
    {
        $user = $this->player();
        $coins = $user->coins;
        $transactions = CoinTransaction::count();
        $match = $this->start($user);
        $this->age($match, 30);

        $this->artisan('matches:abandon-stale')->assertSuccessful();
        $this->endTurn($user, $match, 1)->assertStatus(409);

        $this->assertSame($coins, $user->fresh()->coins);
        $this->assertSame($transactions, CoinTransaction::count());
    }

    /** El cerrojo de «Jugar» no rompe el camino normal y se libera. La carrera real queda pendiente de integración (GAP-021). */
    public function test_ca_p11_f01_a_c10_jugar_dos_veces_con_el_cerrojo_da_una_sola_partida_y_lo_libera(): void
    {
        $user = $this->player();

        $this->actingAs($user)->post('/partidas')->assertRedirect();
        $this->actingAs($user)->post('/partidas')->assertRedirect();

        $this->assertSame(1, GameMatch::where('user_id', $user->id)->count());
        $lock = Cache::lock("match-start:{$user->id}", 5);
        $this->assertTrue($lock->get(), 'El cerrojo queda libre tras «Jugar».');
        $lock->release();
    }

    /** El comando corre con `schedule:test`/`schedule:run` en un proceso hijo que no ve la base en memoria: aquí solo el registro. */
    public function test_ca_p11_f01_a_c05_la_tarea_esta_programada_cada_hora(): void
    {
        $events = collect(app(Schedule::class)->events())->filter(fn ($e) => str_contains($e->command, 'matches:abandon-stale'));

        $this->assertCount(1, $events);
        $this->assertSame('0 * * * *', $events->first()->expression);
    }
}
