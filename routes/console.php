<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
|--------------------------------------------------------------------------
| Lịch chạy tự động (chạy: php artisan schedule:work hoặc cron mỗi phút)
|--------------------------------------------------------------------------
*/
Schedule::command('cart:abandoned')->hourly();
Schedule::command('babies:birthday')->dailyAt('08:00');
Schedule::command('subscriptions:process')->dailyAt('06:00');
Schedule::command('queue:work --stop-when-empty')->everyFiveMinutes()->withoutOverlapping();
