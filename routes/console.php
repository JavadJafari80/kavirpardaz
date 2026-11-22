<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote')->hourly();

// ماژول مشاوره — انقضای رزروهای موقت و یادآوری زمان‌دار
Schedule::command('consultation:expire-pending')->everyFiveMinutes();
Schedule::command('consultation:send-reminders')->everyThirtyMinutes();
Schedule::command('store:release-expired-reservations')->everyFiveMinutes();
