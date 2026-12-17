<?php

namespace App\Modules\Currency\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/* забирает все валюты с API НБРБ */
class NbrbParser
{

    private const ENDPOINT = 'https://api.nbrb.by/exrates/rates?periodicity=0';

    public function fetch(): array
    {
        $response = Http::timeout(15)
        ->withHeaders(['User-Agent' => 'LaravelCurrencyAggregator/1.0'])
        ->get(self::ENDPOINT);

        if (!$response->successful()) {
            Log::error('NBRB fetch failed', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);
            throw new \RuntimeException('NBRB API returned ' . $response->status());
        }

        $data = $response->json();

        return array_map(function (array $item) {
            return [
                'abbreviation' => $item['Cur_Abbreviation'],
                'code' => $item['Cur_Code'],
                'scale' => (int) $item['Cur_Scale'],
                'official_rate' => (float) $item['Cur_OfficialRate'],
                'rate_date' => substr($item['Date'], 0, 10), // '2026-12-16T00:00:00' -> '2026-12-16'
            ];
        }, $data);
    }

}
