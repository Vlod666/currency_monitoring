<?php

namespace App\Modules\Currency\Helpers;

use App\Modules\Currency\Models\BankRate;
use App\Modules\Currency\Models\BvfbTrade;
use App\Modules\Currency\Models\Currency;
use App\Modules\Currency\Models\NbrbRate;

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
}
