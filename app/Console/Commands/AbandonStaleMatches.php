<?php

namespace App\Console\Commands;

use App\Services\MatchLifecycle;
use Illuminate\Console\Command;

class AbandonStaleMatches extends Command
{
    protected $signature = 'matches:abandon-stale';

    protected $description = 'Pasa a abandonada la partida iniciada hace más de 24 horas (CAP11-F01-AC05)';

    public function handle(MatchLifecycle $lifecycle): int
    {
        $this->info("Partidas abandonadas: {$lifecycle->abandonStale()}");

        return self::SUCCESS;
    }
}
