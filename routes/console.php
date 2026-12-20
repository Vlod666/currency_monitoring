<?php

use App\Modules\Currency\Jobs\FetchBankRatesJob;
use App\Modules\Currency\Jobs\FetchBvfbTradesJob;
use App\Modules\Currency\Jobs\FetchNbrbRatesJob;
use App\Modules\Currency\Jobs\SendDailyDigestJob;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::call(fn () => FetchNbrbRatesJob::dispatchSync())->dailyAt('08:05')->name('fetch-nbrb-rates');
Schedule::call(fn () => FetchBvfbTradesJob::dispatchSync())->weekdays()->everyFiveMinutes()->between('10:00', '13:20')->name('fetch-bvfb-trades');
Schedule::call(fn () => FetchBankRatesJob::dispatchSync())->everyFifteenMinutes()->between('8:00', '23:00')->name('fetch-bank-rates');

Schedule::call(fn () => SendDailyDigestJob::dispatch())->dailyAt('13:15');
