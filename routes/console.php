<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote')->hourly();

// Las partidas iniciadas que no se cierran en 24 horas caducan (CAP11-F01-AC05).
Schedule::command('matches:abandon-stale')->hourly()->withoutOverlapping();
