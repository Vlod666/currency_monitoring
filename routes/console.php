<?php

use App\Jobs\FetchBankRatesJob;
use App\Jobs\FetchBvfbTradesJob;
use App\Jobs\FetchNbrbRatesJob;
use App\Jobs\SendDailyDigestJob;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::call(fn () => FetchNbrbRatesJob::dispatchSync())->dailyAt('08:05')->name('fetch-nbrb-rates');
Schedule::call(fn () => FetchBvfbTradesJob::dispatchSync())->weekdays()->everyFiveMinutes()->between('10:30', '13:20')->name('fetch-bvfb-trades');
Schedule::call(fn () => FetchBankRatesJob::dispatchSync())->everyFifteenMinutes()->between('8:00', '23:00')->name('fetch-bank-rates');

Schedule::call(fn () => SendDailyDigestJob::dispatch())->dailyAt('13:15')->name('send-daily-digest');
