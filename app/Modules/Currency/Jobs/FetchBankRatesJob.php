<?php

namespace App\Modules\Currency\Jobs;

use App\Modules\Currency\Models\BankRate;
use App\Modules\Currency\Models\Currency;
use App\Modules\Currency\Services\BankRateParser;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class FetchBankRatesJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $backoff = 120;

    public function handle(BankRateParser $parser): void
    {
        $rows = $parser->fetch();

        $currencies = Currency::whereIn('abbreviation', ['USD', 'EUR', 'RUB'])
            ->get()
            ->keyBy('abbreviation');

        $saved = 0;

        foreach ($rows as $row) {
            if (!isset($row['address']) || !str_contains($row['address'], 'Минск')) {
                continue;
            }

            foreach (['USD', 'EUR', 'RUB'] as $abbr) {
                $currency = $currencies->get($abbr);
                if (!$currency || !isset($row[$abbr])) {
                    continue;
                }

                $buy = $row[$abbr]['buy'] ?? null;
                $sell = $row[$abbr]['sell'] ?? null;

                BankRate::updateOrCreate(
                    [
                        'currency_id' => $currency->id,
                        'bank_name' => $row['bank_name'],
                        'address' => $row['address'],
                    ],
                    [
                        'city' => 'Минск',
                        'url' => $row['url'],
                        'buy_rate' => $buy,
                        'sell_rate' => $sell,
                        'fetched_at' => now(),
                    ]
                );

                $saved++;
            }
        }

        Log::info('Bank rates fetched', ['saved' => $saved]);
    }
}
