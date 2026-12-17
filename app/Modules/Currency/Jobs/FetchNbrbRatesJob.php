<?php

namespace App\Modules\Currency\Jobs;

use App\Modules\Currency\Models\Currency;
use App\Modules\Currency\Models\NbrbRate;
use App\Modules\Currency\Services\NbrbParser;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class FetchNbrbRatesJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $backoff = 60;

    public function handle(NbrbParser $parser): void
    {
        $rows = $parser->fetch();

        $currencies = Currency::all()->keyBy('abbreviation');

        $saved = 0;
        $skipped = 0;

        foreach($rows as $row) {
            $currency = $currencies->get($row['abbreviation']);
            if (!$currency) {
                $skipped++;
                continue;
            }

            $normalized_rate = $row['official_rate'] / $row['scale'];

            NbrbRate::updateOrCreate(
                [
                    'currency_id' => $currency->id,
                    'rate_date' => $row['rate_date'],
                ],
                [
                    'rate' => $normalized_rate,
                    'official_rate' => $row['official_rate'],
                ]
            );

            $saved++;
        }

        Log::info('NBRB rates fetched', [
            'total_in_api' => count($rows),
            'saved' => $saved,
            'skipped' => $skipped,
        ]);
    }
}
