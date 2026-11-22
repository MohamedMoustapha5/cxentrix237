<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('sanctum:prune-expired --hours=24')->daily();
Schedule::command('cxentrix:actions-en-retard')->dailyAt('00:30')->withoutOverlapping();
Schedule::command('cxentrix:archiver')->dailyAt('02:00')->withoutOverlapping();
