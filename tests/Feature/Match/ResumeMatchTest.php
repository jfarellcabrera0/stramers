<?php

namespace Tests\Feature\Match;

use App\Enums\MatchStatus;
use App\Models\CoinTransaction;
use App\Models\GameMatch;
use App\Models\User;
use App\Services\StarterKit;
use Database\Seeders\CardSeeder;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Retomar y abandonar partidas (v0.2/03). Usa el Node real de v0.2/01 y 02: no hay dobles de test.
 */
class ResumeMatchTest extends TestCase
{
    use RefreshDatabase;

    private const HIDDEN_KEYS = ['seed', 'rng', 'deck', 'deckIds', 'catalog_snapshot', 'state'];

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

    public function test_ca_p11_f01_a_c10_recargar_no_expone_informacion_oculta(): void
    {
        $user = $this->player();
        $match = $this->start($user);
        $this->endTurn($user, $match, 1)->assertOk();

        $props = $this->props($user, "/partidas/{$match->id}");

        $found = [];
        $walk = function ($node) use (&$walk, &$found) {
            foreach (is_array($node) ? $node : [] as $key => $value) {
                if (in_array($key, self::HIDDEN_KEYS, true)) {
                    $found[] = $key;
                }
                $walk($value);
            }
        };
        $walk($props);
        $this->assertSame([], $found);
        $this->assertArrayNotHasKey('hand', $props['view']['channels'][1]);
    }

    public function test_ca_p11_f01_a_c10_recargar_conserva_seq_y_el_reintento_devuelve_last_response(): void
    {
        $user = $this->player();
        $match = $this->start($user);
        $first = $this->endTurn($user, $match, 1)->json();

        $this->assertSame(1, $this->props($user, "/partidas/{$match->id}")['seq']);

        // El navegador recargado sigue con seq + 1; un reintento del anterior recibe la misma respuesta.
        $this->endTurn($user, $match, 1)->assertOk()->assertExactJson($first);
        $this->endTurn($user, $match, 2)->assertOk();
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
        $user = $this->player();
        $old = $this->start($user);
        $this->age($old, 25);
        $recent = $this->start($this->player());
        $this->age($recent, 23);
        $young = $this->start($this->player());

        $this->artisan('matches:abandon-stale')->assertSuccessful();

        $this->assertSame(MatchStatus::Abandoned, $old->fresh()->status);
        $this->assertSame(MatchStatus::Started, $recent->fresh()->status, 'A las 23 h sigue en curso.');
        $this->assertSame(MatchStatus::Started, $young->fresh()->status);

        $props = $this->props($user, '/menu');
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

    public function test_ca_p11_f01_a_c05_abandonada_no_se_retoma_no_actua_y_no_da_recompensas(): void
    {
        $user = $this->player();
        $coins = $user->coins;
        $transactions = CoinTransaction::count();
        $match = $this->start($user);
        $this->age($match, 30);

        $this->artisan('matches:abandon-stale')->assertSuccessful();

        $this->assertSame(MatchStatus::Abandoned, $match->fresh()->status);
        $this->actingAs($user)->get("/partidas/{$match->id}")->assertNotFound();
        $this->endTurn($user, $match, 1)->assertStatus(409);
        $this->assertSame(MatchStatus::Abandoned, $match->fresh()->status);
        $this->assertNull($match->fresh()->result);
        $this->assertSame($coins, $user->fresh()->coins);
        $this->assertSame($transactions, CoinTransaction::count());
    }

    /**
     * `schedule:run` lanza el comando en un proceso hijo, que no ve la base de datos en memoria de los tests: aquí se
     * comprueba el registro y el vencimiento; la ejecución real con `schedule:run` queda para una prueba manual con SQLite en disco.
     */
    public function test_ca_p11_f01_a_c05_la_tarea_esta_programada_cada_hora_y_vence_en_punto(): void
    {
        $events = collect(app(Schedule::class)->events())->filter(fn ($e) => str_contains($e->command, 'matches:abandon-stale'));
        $this->assertCount(1, $events);
        $this->assertSame('0 * * * *', $events->first()->expression);

        $this->travelTo(now()->startOfHour());
        $this->assertTrue($events->first()->isDue(app()));
        $this->travelTo(now()->startOfHour()->addMinutes(30));
        $this->assertFalse($events->first()->isDue(app()));
    }
}
