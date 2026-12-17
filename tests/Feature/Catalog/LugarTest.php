<?php

namespace Tests\Feature\Catalog;

use App\Enums\PackType;
use App\Models\Card;
use App\Models\User;
use App\Services\PackOpener;
use Database\Seeders\CardSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Random\Engine\Mt19937;
use Random\Randomizer;
use Tests\TestCase;

/** Lugares y escenarios nuevos (v0.6/12, CAP19-F02). */
class LugarTest extends TestCase
{
    use RefreshDatabase;

    private const NEW_STAGES = ['caida', 'colaboracion', 'velada', 'reddit'];

    public function test_ca_p19_f02_a_c01_construccion_pasa_a_lugar_sin_cambiar_slugs(): void
    {
        $this->seed(CardSeeder::class);
        $before = Card::orderBy('id')->pluck('slug')->all();
        // Una base anterior a v0.6: Andorra todavía es una construcción.
        Card::where('slug', 'andorra')->update(['category' => 'construccion']);

        $migration = require database_path('migrations/2026_12_04_100000_rename_construccion_to_lugar.php');
        $migration->up();

        $this->assertSame('lugar', Card::where('slug', 'andorra')->value('category'));
        $this->assertSame(0, Card::where('category', 'construccion')->count());
        $this->assertSame($before, Card::orderBy('id')->pluck('slug')->all());
        $this->assertContains('lugar', Card::CATEGORIES);
        $this->assertNotContains('construccion', Card::CATEGORIES);
    }

    public function test_CAP19_F02_AC02_los_escenarios_salen_en_sobres_y_valen_en_mazos_sin_configuracion(): void
    {
        $this->seed(CardSeeder::class);

        $this->assertSame(5, Card::where('category', 'lugar')->count());
        $this->assertSame(4, Card::whereIn('slug', self::NEW_STAGES)->where('category', 'lugar')->count());

        $this->app->instance(Randomizer::class, new Randomizer(new Mt19937(7)));
        $user = User::factory()->create(['coins' => 1_000_000]);
        $seen = [];
        for ($i = 0; $i < 100; $i++) {
            foreach (PackType::cases() as $type) {
                foreach (app(PackOpener::class)->open($user, $type) as $drawn) {
                    $seen[$drawn['card']->slug] = true;
                }
            }
        }
        foreach (self::NEW_STAGES as $slug) {
            $this->assertArrayHasKey($slug, $seen, $slug);
        }

        // Valen en mazos como cualquier otra carta.
        $user->cards()->syncWithoutDetaching(Card::whereIn('slug', self::NEW_STAGES)->pluck('id')->all());
        $this->assertSame(4, $user->cards()->whereIn('slug', self::NEW_STAGES)->count());
    }
}
