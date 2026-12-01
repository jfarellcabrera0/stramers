<?php

namespace App\Console\Commands;

use App\Services\MatchPresence;
use Illuminate\Console\Command;

/** Barrido de presencia de las partidas entre amigos (CAP18-F02-AC06, GAP-056): marca desconectados y cierra los abandonos. */
class CheckMatchPresence extends Command
{
    protected $signature = 'matches:check-presence';

    protected $description = 'Marca como desconectados a los jugadores sin latido y cierra por abandono a quien no vuelve a tiempo';

    public function handle(MatchPresence $presence): int
    {
        $result = $presence->sweep();
        $this->info("Desconectados: {$result['marked']}. Abandonos: {$result['forfeited']}.");

        return self::SUCCESS;
    }
}
