<?php

namespace App\Modules\Currency\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Symfony\Component\DomCrawler\Crawler;

class BankRateParser
{
    private const URL = 'https://myfin.by/currency/minsk';

    public function fetch(): array
    {
        $response = Http::timeout(20)
            ->withHeaders([
                'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
                'Accept' => 'text/html',
            ])
            ->get(self::URL);

        if (!$response->successful()) {
            Log::error('Bank rates fetch failed', ['status' => $response->status()]);
            throw new \RuntimeException('Myfin bank page returned ' . $response->status());
        }

        $crawler = new Crawler($response->body());

        $rows = $crawler->filter('table.currencies-courses tbody tr');
        $currentBankName = null;
        $result = [];

        foreach ($rows as $row) {
            $rowCrawler = new Crawler($row);

            // Проверяем, есть ли ссылка на отделение (department)
            $departmentLink = $rowCrawler->filter('a[href*="/department/"]')->first();

            if ($departmentLink->count() > 0) {
                // Это строка филиала
                if ($currentBankName === null) {
                    continue; // не знаем банк — пропускаем
                }

                $url = $departmentLink->attr('href');
                $address = trim($departmentLink->text());

                // Извлекаем курсы из ячеек строки
                $rates = $this->extractRates($rowCrawler);

                if ($rates) {
                    $result[] = [
                        'bank_name' => $currentBankName,
                        'address' => $address,
                        'url' => 'https://myfin.by' . $url,
                        'USD' => $rates['USD'],
                        'EUR' => $rates['EUR'],
                        'RUB' => $rates['RUB'],
                    ];
                }
            } else {
                // Возможно, это строка банка — пытаемся извлечь название
                $bankName = $this->extractBankName($rowCrawler);
                if ($bankName !== null) {
                    $currentBankName = $bankName;
                }
            }
        }

        // на myfin есть дублирование филиалов
        $unique = [];
        foreach ($result as $item) {
            $key = $item['url'];
            if (!isset($unique[$key])) {
                $unique[$key] = $item;
            }
        }

        return array_values($unique);

        //return $result;
    }

    /**
     * Извлекает название банка из строки-заголовка.
     */
    private function extractBankName(Crawler $row): ?string
    {
        // Вариант 1: текст внутри span.fake-link
        $fakeLink = $row->filter('span.fake-link')->first();
        if ($fakeLink->count() > 0) {
            $text = trim($fakeLink->text());
            // Убираем возможные лишние пробелы и пустые строки
            if ($text !== '') {
                return $text;
            }
        }

        // Вариант 2: alt у логотипа банка
        $img = $row->filter('img')->first();
        if ($img->count() > 0) {
            $alt = trim($img->attr('alt', ''));
            if ($alt !== '') {
                return $alt;
            }
        }

        return null;
    }

    /**
     * Извлекает курсы из строки филиала.
     */
    private function extractRates(Crawler $row): ?array
    {
        $cells = $row->filter('td')->each(fn (Crawler $td) => trim($td->text()));

        // Ищем числа с плавающей точкой
        $numbers = [];
        foreach ($cells as $cell) {
            $clean = str_replace([' ', ','], ['', '.'], $cell);
            if (preg_match('/^\d+(?:[.,]\d+)?$/', $clean)) {
                $numbers[] = (float) $clean;
            }
        }

        // Ожидаем 6 чисел: USD buy/sell, EUR buy/sell, RUB buy/sell
        if (count($numbers) >= 6) {
            return [
                'USD' => ['buy' => $numbers[0], 'sell' => $numbers[1]],
                'EUR' => ['buy' => $numbers[2], 'sell' => $numbers[3]],
                'RUB' => ['buy' => $numbers[4], 'sell' => $numbers[5]],
            ];
        }

        return null;
    }
}
