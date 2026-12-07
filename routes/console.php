<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('erp:sync-stock')->everyFiveMinutes()->withoutOverlapping();
Schedule::command('erp:sync-products')->hourly()->withoutOverlapping();
Schedule::command('erp:sync-categories')->daily()->withoutOverlapping();
