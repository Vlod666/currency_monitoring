<?php

namespace App\Helpers;

use App\Models\BankRate;
use App\Models\BvfbTrade;
use App\Models\Currency;
use App\Models\NbrbRate;
use QuickChart;

class TelegramDataBuildHelper
{
    public static function buildNbrbData(): string
    {
        $rates = NbrbRate::with('currency')
            ->whereIn('currency_id', Currency::whereIn('abbreviation', ['USD','EUR','RUB'])->pluck('id'))
            ->orderBy('rate_date')
            ->get()
            ->keyBy(fn ($r) => $r->currency->abbreviation);

        $lines = ["📊 Курс НБРБ"];
        foreach (['USD', 'EUR', 'RUB'] as $abbr) {
            if (isset($rates[$abbr])) {
                $r = $rates[$abbr];
                $suffix = $r->currency->scale > 1 ? " (за {$r->currency->scale})" : "";
                $lines[] = "{$abbr}: " . number_format($r->official_rate, 4) . " BYN{$suffix} на " . $r->rate_date->format('d.m.Y');
            }
        }

        return implode("\n", $lines);
    }

    public static function buildBvfbData(): string
    {
        $trades = BvfbTrade::with('currency')
            ->whereDate('trade_date', today())
            ->get()
            ->keyBy(fn ($t) => $t->currency->abbreviation);

        $lines = ["📈 Торги БВФБ на " . now()->format('d.m.Y')];
        foreach (['USD', 'EUR', 'RUB'] as $abbr) {
            if (isset($trades[$abbr])) {
                $t = $trades[$abbr];
                $sign = $t->change_byn >= 0 ? '+' : '';
                $lines[] = "{$abbr}: " . number_format($t->avg_rate, 4)
                    . " ({$sign}{$t->change_byn} / {$sign}{$t->change_percent}%)";
            } else {
                $lines[] = "{$abbr}: -";
            }
        }

        return implode("\n", $lines);
    }

    public static function buildBestsData(string $abbr, string $action, int $limit): string
    {
        $currency = Currency::where('abbreviation', $abbr)->first();
        if (!$currency) {
            return '';
        }

        $column = $action === 'sell' ? 'sell_rate' : 'buy_rate';
        $order = $action === 'sell' ? 'asc' : 'desc';

        $bests = BankRate::where('currency_id', $currency->id)
            ->where('city', 'Минск')
            ->whereNotNull($column)
            ->orderBy($column, $order)
            ->limit($limit)
            ->get();

        if (!$bests) {
            return '';
        }

        $label = $action === 'sell' ? 'продажи' : 'покупки';
        $msg = "🏆 Лучшие курсы {$label} {$abbr}:\n";
        foreach ($bests as $best) {
            $msg = $msg . number_format($best->$column, 4) . " BYN - " 
            . "🏦 {$best->bank_name}, " 
            . "📍 <a href=\"{$best->url}\">{$best->address}</a>"
            . ", 🕒 " . $best->updated_at->format('d.m.Y H:i') . "\n";
        }

        return $msg;
    }

    public static function generateNbrbChart(string $abbreviation, int $days = 10): string
    {
        $currency = Currency::where('abbreviation', $abbreviation)->firstOrFail();

        $rates = NbrbRate::where('currency_id', $currency->id)
            ->where('rate_date', '>=', now()->subDays($days))
            ->orderBy('rate_date')
            ->get();

        $labels = $rates->map(fn ($r) => $r->rate_date->format('d.m'))->toArray();
        $data = $rates->map(fn ($r) => (float) $r->official_rate)->toArray();

        $chart = new QuickChart([
            'width' => 600,
            'height' => 300,
            'backgroundColor' => '#ffffff',
        ]);

        $chart->setConfig([
            'type' => 'line',
            'data' => [
                'labels' => $labels,
                'datasets' => [[
                    'label' => $abbreviation . '/BYN',
                    'data' => $data,
                    'borderColor' => '#2563eb',
                    'backgroundColor' => 'rgba(37, 99, 235, 0.1)',
                    'fill' => true,
                    'tension' => 0.3,
                ]],
            ],
            'options' => [
                'plugins' => [
                    'title' => [
                        'display' => true,
                        'text' => "Курс НБРБ {$abbreviation} за {$days} дней",
                    ],
                ],
                'scales' => [
                    'y' => ['ticks' => ['callback' => 'function(v){return v.toFixed(4)}']],
                ],
            ],
        ]);

        return $chart->getUrl(); // возвращает URL изображения
    }
}
