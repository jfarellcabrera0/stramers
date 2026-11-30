<?php

namespace Tests\Feature\Progression;

use App\Enums\CoinReason;
use App\Models\CoinTransaction;
use App\Models\User;
use App\Services\Achievements;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Tests\TestCase;

class AchievementsTest extends TestCase
{
    use RefreshDatabase;

    public function test_ca_p14_f01_a_c01_logros_json_valido_slugs_unicos_y_campos(): void
    {
        $all = json_decode(file_get_contents(database_path('data/logros.json')), true, flags: JSON_THROW_ON_ERROR);

        // OQ-015: 12 logros con recompensa por tramos; GAP-012 recoge la asignación.
        $this->assertCount(12, $all);
        $this->assertSame(array_unique(array_column($all, 'slug')), array_column($all, 'slug'), 'Slugs únicos');

        foreach ($all as $achievement) {
            foreach (['slug', 'name', 'description', 'icon'] as $field) {
                $this->assertIsString($achievement[$field] ?? null, "{$achievement['slug']}: {$field}");
                $this->assertNotSame('', $achievement[$field]);
            }
            $this->assertMatchesRegularExpression('/^[a-z0-9_]+$/', $achievement['slug']);
            $this->assertIsInt($achievement['reward']);
            $this->assertContains($achievement['reward'], [100, 250, 500], 'Tramos de OQ-015: 100, 250 o 500');
            $this->assertIsString($achievement['trigger']['type'] ?? null, "{$achievement['slug']}: condición");
        }

        $this->assertCount(12, app(Achievements::class)->all());
    }

    public function test_ca_p14_f01_a_c02_pantalla_desbloqueados_con_fecha_bloqueados_y_contador(): void
    {
        $user = User::factory()->create();
        $this->travelTo(now()->setDate(2026, 11, 29)->setTime(10, 0));
        app(Achievements::class)->unlock($user, 'primera_victoria');

        $this->actingAs($user)->get('/logros')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Achievements/Index')
                ->where('unlockedCount', 1)
                ->where('total', 12)
                ->has('achievements', 12)
                ->where('achievements.0.slug', 'primera_victoria')
                ->where('achievements.0.unlocked_at', fn ($d) => str_starts_with($d, '2026-11-29'))
                ->where('achievements.1.unlocked_at', null)
                ->where('achievements.1.description', fn ($d) => $d !== ''));
    }

    public function test_ca_p14_f01_a_c02_pantalla_requiere_sesion_y_solo_muestra_los_propios(): void
    {
        $this->get('/logros')->assertRedirect('/login');

        $otro = User::factory()->create();
        app(Achievements::class)->unlock($otro, 'primera_victoria');

        $this->actingAs(User::factory()->create())->get('/logros')
            ->assertInertia(fn ($page) => $page->where('unlockedCount', 0));
    }

    public function test_unlock_idempotente_abona_una_vez_y_notifica(): void
    {
        $user = User::factory()->create();
        $before = $user->fresh()->coins;
        $service = app(Achievements::class);

        $this->assertTrue($service->unlock($user, 'primera_victoria'));
        $this->assertFalse($service->unlock($user, 'primera_victoria'));

        $this->assertSame($before + 100, $user->fresh()->coins, 'Se abona una sola vez');
        $this->assertSame(1, CoinTransaction::where('user_id', $user->id)->where('reason', CoinReason::Achievement)->count());
        $this->assertSame(1, $user->notifications()->count());
        $data = $user->notifications()->first()->data;
        $this->assertSame('achievement', $data['kind']);
        $this->assertSame('Logro desbloqueado: Primera victoria', $data['text']);
        $this->assertSame('/logros', $data['url']);
    }

    public function test_unlock_con_slug_desconocido_falla_sin_efectos(): void
    {
        $user = User::factory()->create();
        $before = $user->fresh()->coins;

        try {
            app(Achievements::class)->unlock($user, 'no_existe');
            $this->fail('Debía lanzar InvalidArgumentException');
        } catch (InvalidArgumentException) {
            $this->assertSame($before, $user->fresh()->coins);
            $this->assertSame(0, $user->notifications()->count());
        }
    }

    public function test_ca_p14_f01_a_c02_menu_ofrece_acceso_a_logros(): void
    {
        // Pendiente de integración: la comprobación visual del menú se hace con Playwright (GAP-002).
        $this->actingAs(User::factory()->create())->get('/menu')
            ->assertSee('"achievements.index"', false);
    }

    public function test_ca_p14_f01_a_c02_contador_ignora_slugs_que_ya_no_existen(): void
    {
        $user = User::factory()->create();
        app(Achievements::class)->unlock($user, 'primera_victoria');
        DB::table('achievement_user')->insert(['user_id' => $user->id, 'achievement_slug' => 'retirado', 'unlocked_at' => now()]);

        $this->actingAs($user)->get('/logros')
            ->assertInertia(fn ($page) => $page->where('unlockedCount', 1)->where('total', 12));
    }
}
