<?php

namespace Tests\Feature\Match;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Las `started` con el azar de sfc32 (4 enteros) se abandonan al pasar a ChaCha20 (GAP-041); las demás se conservan. */
class AbandonOldRngMigrationTest extends TestCase
{
    use RefreshDatabase;

    private function row(User $user, string $status, string $seed, array $rng): int
    {
        return DB::table('matches')->insertGetId([
            'user_id' => $user->id, 'status' => $status, 'seed' => $seed, 'difficulty' => 'normal',
            'state' => json_encode(['rng' => $rng]), 'created_at' => now(),
        ]);
    }

    public function test_ca_p11_f01_a_c14_started_con_el_azar_antiguo_se_abandonan_y_las_nuevas_no(): void
    {
        $user = User::factory()->create();
        $old = $this->row($user, 'started', str_repeat('a', 32), [1, 2, 3, 4]);
        $new = $this->row($user, 'started', str_repeat('b', 32), [1, 2, 3, 4, 0, 5]);
        $finished = $this->row($user, 'finished', str_repeat('c', 32), [1, 2, 3, 4]);

        (require database_path('migrations/2026_11_30_190000_abandon_matches_with_old_rng.php'))->up();

        $this->assertSame('abandoned', DB::table('matches')->find($old)->status);
        $this->assertSame('started', DB::table('matches')->find($new)->status);
        $this->assertSame('finished', DB::table('matches')->find($finished)->status);
    }
}
