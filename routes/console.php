<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote')->hourly();

// Las partidas iniciadas que no se cierran en 24 horas caducan (CAP11-F01-AC05).
Schedule::command('matches:abandon-stale')->hourly()->withoutOverlapping();

// Respaldo del tiempo de turno (CAP18-F02-AC04, GAP-053): el trabajo retrasado lo pasa a su hora; esto recoge los que no llegaron.
Schedule::command('matches:expire-turns')->everyMinute()->withoutOverlapping();

// Las invitaciones sin respuesta caducan a los 2 minutos (CAP18-F01-AC02, OQ-018); quien lee o envía también las caduca.
Schedule::command('invitations:expire')->everyMinute()->withoutOverlapping();

// Presencia en las partidas entre amigos: marca desconectados y cierra los abandonos vencidos (CAP18-F02-AC06, GAP-056).
Schedule::command('matches:check-presence')->everyMinute()->withoutOverlapping();
