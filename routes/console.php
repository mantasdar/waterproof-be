<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Schedule product scraping
Schedule::command('products:scrape --all')
    ->dailyAt(config('scraper.schedule_time', '03:00'))
    ->withoutOverlapping()
    ->onOneServer();

// Schedule JSON export after scraping completes
Schedule::command('products:export --waterproof-only --in-stock-only')
    ->dailyAt(config('scraper.export_time', '05:00'))
    ->withoutOverlapping()
    ->onOneServer();
