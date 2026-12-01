<?php

namespace App\Console\Commands;

use App\Services\TurnTimeouts;
use Illuminate\Console\Command;

/** Barrida de respaldo del tiempo de turno (CAP18-F02-AC04, GAP-053): pasa los turnos vencidos cuyo trabajo en cola no llegó. */
class ExpireTurns extends Command
{
    protected $signature = 'matches:expire-turns';

    protected $description = 'Pasa el turno de las partidas entre amigos cuyo plazo ha vencido (respaldo del trabajo en cola)';

    public function handle(TurnTimeouts $timeouts): int
    {
        $this->info("Turnos pasados: {$timeouts->sweep()}");

        return self::SUCCESS;
    }
}
