<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Horário comercial: segunda (1) a sábado (6), das 09:00 às 19:00 (Brasília)
Schedule::command('erp:sync-stock --source=cron')
    ->everyFiveMinutes()
    ->timezone('America/Sao_Paulo')
    ->days([1, 2, 3, 4, 5, 6])
    ->between('09:00', '19:00')
    ->withoutOverlapping();

Schedule::command('erp:sync-products --source=cron')
    ->hourly()
    ->timezone('America/Sao_Paulo')
    ->days([1, 2, 3, 4, 5, 6])
    ->between('09:00', '19:00')
    ->withoutOverlapping();

Schedule::command('erp:sync-categories --source=cron')
    ->dailyAt('09:00')
    ->timezone('America/Sao_Paulo')
    ->days([1, 2, 3, 4, 5, 6])
    ->withoutOverlapping();
