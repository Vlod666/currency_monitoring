<?php

namespace App\Modules\Currency\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/* забирает текущие биржевые торги с myfin */
class BvfbParser
{
    private const URL = 'https://myfin.by/currency/torgi-na-bvfb';

    /**
     * [
     *   'USD' => ['avg_rate' => 3.0421, 'change_byn' => 0.0011, 'change_percent' => 0.04],
     *   'EUR' => [...],
     *   'RUB' => [...],
     * ]
     */
    public function fetch(): array
    {
        $response = Http::timeout(20)
            ->withHeaders([
                'User-Agent' => 'Mozilla/5.0 (compatible; LaravelCurrencyAggregator/1.0)',
                'Accept' => 'text/html',
            ])
            ->get(self::URL);

        if (!$response->successful()) {
            Log::error('BVFB fetch failed', [
                'status' => $response->status(),
            ]);
            throw new \RuntimeException('BVFB page returned ' . $response->status());
        }

        return $this->parseTodayChanges($response->body());
    }

    private function parseTodayChanges(string $html): array
    {
        $dom = new \DOMDocument();
        @$dom->loadHTML('<?xml encoding="UTF-8">' . $html);
        $xpath = new \DOMXPath($dom);

        $map = [
            'USD' => 'usd',
            'EUR' => 'eur',
            'RUB' => 'rub',
        ];

        // 1. Средние курсы из верхних карточек
        $avgRates = $this->parseAvgRates($xpath);

        // 2. Изменения из строки "За сегодня"
        $todayRow = null;
        foreach ($xpath->query('//div[contains(@class,"multiple-value-change-table__row")]') as $row) {
            if (str_contains($row->textContent, 'За сегодня')) {
                $todayRow = $row;
                break;
            }
        }

        $result = [];

        foreach ($map as $code => $type) {
            $changeByn = null;
            $changePercent = null;

            if ($todayRow) {
                $cell = $xpath->query(
                    './/div[contains(@class,"multiple-value-change-table__cell")][@data-currency-type="' . $type . '"]',
                    $todayRow
                )->item(0);

                if ($cell) {
                    preg_match_all('/[+-]?\d+[.,]\d+/', $cell->textContent, $m);
                    $changeByn = isset($m[0][0]) ? (float) str_replace(',', '.', $m[0][0]) : null;
                    $changePercent = isset($m[0][1]) ? (float) str_replace(',', '.', $m[0][1]) : null;
                }
            }

            $result[$code] = [
                'avg_rate' => $avgRates[$code] ?? null,
                'change_byn' => $changeByn,
                'change_percent' => $changePercent,
            ];
        }

        return $result;
    }

    /**
     * Средние курсы из верхних карточек .currency-detailed-change-card
     */
    private function parseAvgRates(\DOMXPath $xpath): array
    {
        $slugMap = [
            'dollara' => 'USD',
            'euro' => 'EUR',
            'rublya' => 'RUB',
        ];

        $result = [];

        foreach ($xpath->query('//div[contains(@class,"currency-detailed-change-card")]') as $card) {
            $link = $xpath->query('.//a[contains(@class,"currency-detailed-change-card__currency")]', $card)->item(0);
            if (!$link instanceof \DOMElement) {
                continue;
            }           

            $href = $link->getAttribute('href');
            foreach ($slugMap as $slug => $code) {
                if (!str_contains($href, 'kurs-' . $slug)) {
                    continue;
                }

                $valueNode = $xpath->query(
                    './/div[contains(@class,"currency-detailed-change-card__value")]/span',
                    $card
                )->item(0);

                if ($valueNode) {
                    preg_match('/\d+[.,]\d+/', $valueNode->textContent, $m);
                    if ($m) {
                        $result[$code] = (float) str_replace(',', '.', $m[0]);
                    }
                }
                break;
            }
        }

        return $result;
    }
}
