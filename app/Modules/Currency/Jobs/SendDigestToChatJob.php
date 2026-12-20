<?php

namespace App\Modules\Currency\Jobs;

use App\Modules\Currency\Models\BankRate;
use App\Modules\Currency\Models\BvfbTrade;
use App\Modules\Currency\Models\Currency;
use App\Modules\Currency\Models\NbrbRate;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class SendDigestToChatJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $backoff = 60;

    public function __construct(public int $chatId) {}

    public function handle(): void
    {
        $text = $this->buildDigest();
        SendTelegramMessageJob::dispatch($this->chatId, $text, ['parse_mode' => 'HTML']);
    }

    private function buildDigest(): string
    {
        $lines = ["📅 Сводка на " . now()->format('d.m.Y')];

        $nbrb = NbrbRate::with('currency')
            ->whereIn('currency_id', Currency::whereIn('abbreviation', ['USD','EUR','RUB'])->pluck('id'))
            ->latest('rate_date')
            ->take(3)
            ->get()
            ->keyBy(fn ($r) => $r->currency->abbreviation);

        if ($nbrb->isNotEmpty()) {
            $lines[] = "\n🇧🇾 НБРБ:";
            foreach (['USD', 'EUR', 'RUB'] as $abbr) {
                if (isset($nbrb[$abbr])) {
                    $r = $nbrb[$abbr];
                    $lines[] = "  {$abbr}: " . number_format($r->official_rate, 4) . " BYN";
                }
            }
        }

        $bvfb = BvfbTrade::with('currency')
            ->whereDate('trade_date', today())
            ->get()
            ->keyBy(fn ($t) => $t->currency->abbreviation);

        if ($bvfb->isNotEmpty()) {
            $lines[] = "\n📈 БВФБ:";
            foreach (['USD', 'EUR', 'RUB'] as $abbr) {
                if (isset($bvfb[$abbr])) {
                    $t = $bvfb[$abbr];
                    $sign = $t->change_byn >= 0 ? '+' : '';
                    $lines[] = "  {$abbr}: " . number_format($t->avg_rate, 4)
                        . " ({$sign}{$t->change_percent}%)";
                }
            }
        }

        $usd = Currency::where('abbreviation', 'USD')->first();
        if ($usd) {
            $bestBuy = BankRate::where('currency_id', $usd->id)
                ->where('city', 'Минск')->whereNotNull('buy_rate')
                ->orderByDesc('buy_rate')->first();
            $bestSell = BankRate::where('currency_id', $usd->id)
                ->where('city', 'Минск')->whereNotNull('sell_rate')
                ->orderBy('sell_rate')->first();

            if ($bestBuy) {
                $lines[] = "\n💰 USD покупка: " . number_format($bestBuy->buy_rate, 4)
                    . " ({$bestBuy->bank_name}, <a href=\"{$bestBuy->url}\">{$bestBuy->address}</a>))"
                    . " 🕒 " . $bestBuy->updated_at->format('d.m.Y H:i') . "\n\n";
            }
            if ($bestSell) {
                $lines[] = "💸 USD продажа: " . number_format($bestSell->sell_rate, 4)
                    . " ({$bestSell->bank_name}, <a href=\"{$bestSell->url}\">{$bestSell->address}</a>)"
                    . " 🕒 " . $bestSell->updated_at->format('d.m.Y H:i') . "\n\n";
            }
        }

        return implode("\n", $lines);
    }
}
