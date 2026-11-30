<?php

use App\Jobs\AgeInTransit;
use App\Jobs\FlagNearEd;
use App\Jobs\TrainDrugModels;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Job harian (FR-15/FR-20/FR-22) — dijalankan malam hari agar tidak mengganggu operasional.
Schedule::job(new FlagNearEd)->dailyAt('01:00')->withoutOverlapping()->onOneServer();
Schedule::job(new AgeInTransit)->dailyAt('01:15')->withoutOverlapping()->onOneServer();
Schedule::job(new TrainDrugModels)->dailyAt('02:00')->withoutOverlapping()->onOneServer();
