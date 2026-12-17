<?php

namespace App\Modules\Currency\Jobs;

use App\Modules\Currency\Models\BvfbTrade;
use App\Modules\Currency\Models\Currency;
use App\Modules\Currency\Services\BvfbParser;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class FetchBvfbTradesJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $backoff = 60;

    public function handle(BvfbParser $parser): void
    {
        $now = now();
        $isWeekday = $now->isWeekday();
        $isTradingHours = $now->between(
            $now->copy()->setTime(10, 0),
            $now->copy()->setTime(13, 20)
        );

        if (!$isWeekday || !$isTradingHours) {
            Log::info('BVFB fetch skipped: outside trading hours', ['now' => $now->toDateTimeString()]);
            return;
        }

        $data = $parser->fetch();
        $currencies = Currency::whereIn('abbreviation', ['USD', 'EUR', 'RUB'])->get()->keyBy('abbreviation');
        $trade_date = $now->toDateString();
        $saved = 0;

        foreach ($data as $abbreviation => $row) {
            $currency = $currencies->get($abbreviation);
            if (!$currency) {
                continue;
            }

            $avgRate = $row['avg_rate'] ?? null;
            if ($avgRate === null) {
                continue;
            }

            BvfbTrade::updateOrCreate(
                [
                    'currency_id' => $currency->id,
                    'trade_date' => $trade_date,
                ],
                [
                    'avg_rate' => $row['avg_rate'],
                    'change_byn' => $row['change_byn'] ?? null,
                    'change_percent' => $row['change_percent'] ?? null,
                ]
            );

            $saved++;
        }

        Log::info('BVFB trades fetched', ['saved' => $saved, 'trade_date' => $trade_date]);
    }
}
