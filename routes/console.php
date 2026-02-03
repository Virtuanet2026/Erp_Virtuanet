<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

//backup diario a las 02:00 AM
Schedule::command('backup:run')->dailyAt('02:00');

// Programa la limpieza diaria a las 02:30 AM (mantiene solo 3 según config)
Schedule::command('backup:clean')->dailyAt('02:30');

// Ejecuta el análisis de IA todos los días a la medianoche
Schedule::command('ai:analyze-stock')->daily();