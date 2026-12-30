<?php

use App\Models\Workspace;
use App\Services\AdPlanner;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::call(function (): void {
    Workspace::whereNotNull('ad_settings')->eachById(function ($workspace) {
        app(AdPlanner::class)->ensureDailyCard($workspace);
    });
})->name('ads:daily')->everyMinute()->withoutOverlapping(10);
