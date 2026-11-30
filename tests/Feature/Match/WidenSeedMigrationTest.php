<?php

namespace Tests\Feature\Match;

use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Migración de la semilla de 31 a 128 bits (v0.2.1/01, GAP-032). Ejecuta la migración real sobre filas del esquema anterior. */
class WidenSeedMigrationTest extends TestCase
{
    use RefreshDatabase;

    private function migration(): object
    {
        return require database_path('migrations/2026_11_30_120000_widen_matches_seed.php');
    }

    private function row(User $user, string $status, int|string $seed): int
    {
        return DB::table('matches')->insertGetId([
            'user_id' => $user->id, 'status' => $status, 'seed' => $seed, 'difficulty' => 'normal',
            'result' => $status === 'finished' ? 'win' : null, 'turns' => $status === 'finished' ? 9 : null,
            'state' => json_encode(['rng' => 123456]), 'created_at' => now(),
        ]);
    }

    public function test_ca_p11_f01_a_c14_partidas_started_antiguas_se_abandonan_en_la_migracion(): void
    {
        $user = User::factory()->create();
        $this->migration()->down(); // esquema anterior: semilla entera
        $started = $this->row($user, 'started', 1234567);
        $finished = $this->row($user, 'finished', 255);
        $abandoned = $this->row($user, 'abandoned', 7);

        $this->migration()->up();

        $this->assertSame('abandoned', DB::table('matches')->find($started)->status);
        $this->assertSame('finished', DB::table('matches')->find($finished)->status);
        $this->assertSame('abandoned', DB::table('matches')->find($abandoned)->status);
        $this->assertSame(3, DB::table('matches')->count(), 'Ninguna partida antigua se borra.');
        $this->assertSame(str_repeat('0', 30).'ff', DB::table('matches')->find($finished)->seed, 'La semilla antigua se conserva como 32 caracteres hexadecimales.');
        $this->assertSame(str_repeat('0', 26).'12d687', DB::table('matches')->find($started)->seed);
    }

    public function test_ca_p11_f01_a_c14_la_columna_admite_128_bits_y_conserva_el_indice_unico_por_jugador(): void
    {
        $user = User::factory()->create();
        $seed = 'f0e1d2c3b4a5968778695a4b3c2d1e0f';
        $this->row($user, 'abandoned', $seed);
        $this->assertSame($seed, DB::table('matches')->where('user_id', $user->id)->value('seed'));

        $this->expectException(QueryException::class);
        $this->row($user, 'abandoned', $seed);
    }
}
