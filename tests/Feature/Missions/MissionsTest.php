<?php

namespace Tests\Feature\Missions;

use App\Enums\CoinReason;
use App\Models\CoinTransaction;
use App\Models\GameMatch;
use App\Models\UnopenedPack;
use App\Models\User;
use Database\Seeders\CardSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Misiones diarias y semanales con RECOGER (v0.6/45, GAP-095). Las partidas se insertan ya terminadas (sin Node): el progreso
 * se calcula sobre `matches`, así que no hace falta jugarlas. Dobles de test: ninguno.
 */
class MissionsTest extends TestCase
{
    use RefreshDatabase;

    private int $seed = 1000;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CardSeeder::class);
        // Miércoles a mediodía en Madrid: el lunes de la semana es el 14 y el día es el 16.
        $this->travelTo(now('Europe/Madrid')->setDate(2026, 12, 16)->setTime(12, 0));
    }

    /** @param  list<string>  $cards */
    private function finished(User $user, string $result = 'lose', array $cards = [], ?\DateTimeInterface $at = null, string $mode = 'single'): void
    {
        GameMatch::forceCreate([
            'user_id' => $user->id, 'status' => 'finished', 'mode' => $mode, 'difficulty' => 'normal', 'result' => $result,
            'turns' => 5, 'seed' => $this->seed++, 'last_response' => ['x' => 1], 'stats' => ['cardsPlayed' => $cards],
            'finished_at' => $at ? Carbon::instance($at)->setTimezone(config('app.timezone')) : now(), 'created_at' => now(),
        ]);
    }

    /** @return array<string, array<string, mixed>> misiones por clave */
    private function missions(User $user): array
    {
        $page = $this->actingAs($user)->get('/misiones')->assertOk()->viewData('page')['props']['missions'];

        return collect($page['daily'])->merge($page['weekly'])->keyBy('key')->all();
    }

    public function test_ga_p095_misione_s_a_c01_pantalla_con_tres_diarias_y_una_semanal_con_cifras_de_la_configuracion(): void
    {
        $m = $this->missions(User::factory()->create());

        $this->assertSame(['play_3', 'win_1', 'streamers_10', 'days_5'], array_keys($m));
        $this->assertSame([3, 1, 10, 5], array_column($m, 'target'));
        $this->assertSame(['coins' => 50, 'pack' => null], $m['play_3']['reward']);
        $this->assertSame(['coins' => 0, 'pack' => 'normal'], $m['win_1']['reward']);
        $this->assertSame(['coins' => 200, 'pack' => 'normal'], $m['days_5']['reward']);
        $this->assertSame([0, 0, 0, 0], array_column($m, 'progress'));
    }

    public function test_ga_p095_misione_s_a_c01_requiere_sesion(): void
    {
        $this->get('/misiones')->assertRedirect('/login');
    }

    public function test_ga_p095_misione_s_a_c02_progreso_de_partidas_victorias_y_streamers_jugados(): void
    {
        $user = User::factory()->create();
        $this->finished($user, 'win', ['streamer', 'otaku', 'streamer', 'callate']); // callate no es streamer
        $this->finished($user, 'lose', ['programador']);

        $m = $this->missions($user);
        $this->assertSame(2, $m['play_3']['progress']);
        $this->assertSame(1, $m['win_1']['progress']);
        $this->assertSame(4, $m['streamers_10']['progress']);
        $this->assertTrue($m['win_1']['claimable']);
        $this->assertFalse($m['play_3']['claimable']);
    }

    public function test_ga_p095_misione_s_a_c02_no_cuentan_amigos_tutorial_ni_partidas_de_otro_jugador(): void
    {
        $user = User::factory()->create();
        $this->finished($user, 'win', [], null, 'friend');
        $this->finished($user, 'win', [], null, 'tutorial');
        $this->finished(User::factory()->create(), 'win');

        $this->assertSame(0, $this->missions($user)['play_3']['progress']);
    }

    public function test_ga_p095_misione_s_a_c03_las_diarias_se_renuevan_a_medianoche_de_madrid(): void
    {
        $user = User::factory()->create();
        $this->finished($user, 'win', [], now('Europe/Madrid')->startOfDay()->subMinute()); // ayer 23:59
        $this->assertSame(0, $this->missions($user)['win_1']['progress']);

        $this->finished($user, 'win', [], now('Europe/Madrid')->startOfDay()->addMinute()); // hoy 00:01
        $this->assertSame(1, $this->missions($user)['win_1']['progress']);
    }

    public function test_ga_p095_misione_s_a_c04_la_semanal_cuenta_dias_distintos_y_se_renueva_el_lunes(): void
    {
        $user = User::factory()->create();
        $monday = now('Europe/Madrid')->startOfWeek();
        $this->finished($user, 'lose', [], $monday->copy()->subMinute()); // domingo anterior: no cuenta
        $this->finished($user, 'lose', [], $monday->copy()->addHour());
        $this->finished($user, 'lose', [], $monday->copy()->addHours(5)); // mismo día
        $this->finished($user, 'lose', [], $monday->copy()->addDays(2)->addHour());

        $this->assertSame(2, $this->missions($user)['days_5']['progress']);
    }

    public function test_ga_p095_misione_s_a_c05_recoger_monedas_con_wallet_y_movimiento(): void
    {
        $user = User::factory()->create();
        $before = $user->fresh()->coins;
        foreach (range(1, 3) as $_) {
            $this->finished($user);
        }

        $this->actingAs($user)->post('/misiones/play_3/recoger')->assertRedirect();

        $this->assertSame($before + 50, $user->fresh()->coins);
        $tx = CoinTransaction::where('user_id', $user->id)->where('reason', CoinReason::MissionReward->value)->sole();
        $this->assertSame([50, $before + 50, 'play_3'], [$tx->amount, $tx->balance_after, $tx->meta['mission']]);
        $this->assertTrue($this->missions($user)['play_3']['claimed']);
        $this->assertFalse($this->missions($user)['play_3']['claimable']);
    }

    public function test_ga_p095_misione_s_a_c05_recoger_sobre_normal_sin_abrir(): void
    {
        $user = User::factory()->create();
        $this->finished($user, 'win');

        $this->actingAs($user)->post('/misiones/win_1/recoger')->assertRedirect();

        $pack = UnopenedPack::where('user_id', $user->id)->sole();
        $this->assertSame('normal', $pack->pack_type->value);
        $this->assertNull($pack->opened_at);
    }

    public function test_ga_p095_misione_s_a_c05_la_semanal_da_sobre_y_monedas(): void
    {
        $user = User::factory()->create();
        $before = $user->fresh()->coins;
        $monday = now('Europe/Madrid')->startOfWeek();
        foreach (range(0, 4) as $d) {
            $this->finished($user, 'lose', [], $monday->copy()->addDays($d)->addHour());
        }
        $this->travelTo($monday->copy()->addDays(4)->setTime(20, 0));

        $this->actingAs($user)->post('/misiones/days_5/recoger')->assertRedirect();

        $this->assertSame($before + 200, $user->fresh()->coins);
        $this->assertSame(1, UnopenedPack::where('user_id', $user->id)->count());
    }

    public function test_ga_p095_misione_s_a_c06_no_se_recoge_incompleta_ni_dos_veces_ni_desconocida(): void
    {
        $user = User::factory()->create();
        $before = $user->fresh()->coins;

        $this->actingAs($user)->post('/misiones/win_1/recoger')->assertStatus(409);
        $this->actingAs($user)->post('/misiones/no_existe/recoger')->assertNotFound();

        $this->finished($user, 'win');
        $this->actingAs($user)->post('/misiones/win_1/recoger')->assertRedirect();
        $this->actingAs($user)->post('/misiones/win_1/recoger')->assertStatus(409);

        $this->assertSame(1, UnopenedPack::where('user_id', $user->id)->count());
        $this->assertSame($before, $user->fresh()->coins);
    }

    public function test_ga_p095_misione_s_a_c06_al_dia_siguiente_se_puede_volver_a_recoger(): void
    {
        $user = User::factory()->create();
        $this->finished($user, 'win');
        $this->actingAs($user)->post('/misiones/win_1/recoger')->assertRedirect();

        $this->travelTo(now()->addDay());
        $this->finished($user, 'win');
        $this->actingAs($user)->post('/misiones/win_1/recoger')->assertRedirect();

        $this->assertSame(2, UnopenedPack::where('user_id', $user->id)->count());
    }

    public function test_ga_p095_misione_s_a_c07_las_cifras_salen_de_la_configuracion(): void
    {
        config(['stramers.missions.daily.0.target' => 1, 'stramers.missions.daily.0.coins' => 7]);
        $user = User::factory()->create();
        $before = $user->fresh()->coins;
        $this->finished($user);

        $this->actingAs($user)->post('/misiones/play_3/recoger')->assertRedirect();

        $this->assertSame($before + 7, $user->fresh()->coins);
    }
}
