<?php

namespace Database\Seeders;

use App\Enums\CoinReason;
use App\Models\User;
use App\Services\Wallet;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();

        if (! User::where('email', 'test@example.com')->exists()) {
            $user = User::factory()->create([
                'name' => 'Test User',
                'email' => 'test@example.com',
            ]);

            app(Wallet::class)->credit($user, config('stramers.starting_coins'), CoinReason::StartingBalance);
        }

        $this->call(CardSeeder::class);
    }
}
