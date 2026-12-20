<?php

namespace App\Console\Commands;

use App\Modules\Currency\Models\BankRate;
use App\Modules\Currency\Models\BvfbTrade;
use App\Modules\Currency\Models\Currency;
use App\Modules\Currency\Models\CurrencySubscriber;
use App\Modules\Currency\Models\NbrbRate;
use App\Modules\Currency\Services\TelegramNotifier;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Telegram\Bot\Api;

#[Signature('app:telegram-poll')]
#[Description('launch telegram-poll')]
class TelegramPoll extends Command
{
    private const HELP_TEXT = "Доступные команды:\n"
            . "/nbrb — курс НБРБ\n"
            . "/bvfb — биржевые торги\n"
            . "/best usd buy — лучший курс покупки USD\n"
            . "/best usd sell — лучший курс продажи USD\n"
            . "/subscribe — подписаться на ежедневную сводку\n"
            . "/unsubscribe — отписаться";

    public function handle(): void
    {
        $telegram = new Api(env('TELEGRAM_BOT_TOKEN'));
        $lastUpdateId = 0;

        $this->info('Polling started...');

        while (true) {
            $updates = $telegram->getUpdates([
                'offset' => $lastUpdateId + 1,
                'timeout' => 30,
            ]);

            foreach ($updates as $update) {
                $lastUpdateId = $update->getUpdateId();
                $this->handleUpdate($update);
            }
        }
    }

    private function handleUpdate($update): void
    {
        if (!$update->isType('message')) {
            return;
        }

        $message = $update->getMessage();
        $chatId = $message->getChat()->getId();
        $username = $message->getChat()->getUsername();
        $text = trim($message->getText() ?? '');

        CurrencySubscriber::firstOrCreate(
            ['chat_id' => $chatId],
            ['username' => $username, 'is_active' => false]
        );

        match (true) {
            $text === '/start' => $this->sendWelcome($chatId),
            $text === '/help' => $this->sendHelp($chatId),
            $text === '/nbrb' => $this->sendNbrb($chatId),
            $text === '/bvfb' => $this->sendBvfb($chatId),
            str_starts_with($text, '/best') => $this->sendBest($chatId, $text),
            $text === '/subscribe' => $this->subscribe($chatId),
            $text === '/unsubscribe' => $this->unsubscribe($chatId),
            default => TelegramNotifier::send($chatId, "Неизвестная команда.\n" . self::HELP_TEXT),
        };
    }

    private function sendWelcome(int $chatId): void
    {
        $text = "👋 Добро пожаловать!\n\n" . self::HELP_TEXT;

        TelegramNotifier::send($chatId, $text);
    }

    private function sendHelp(int $chatId): void
    {
        TelegramNotifier::send($chatId, self::HELP_TEXT);
    }

    private function subscribe(int $chatId): void
    {
        CurrencySubscriber::updateOrCreate(
            ['chat_id' => $chatId],
            ['is_active' => true]
        );
        TelegramNotifier::send($chatId, '✅ Вы подписаны на ежедневную сводку (09:00)');
    }

    private function unsubscribe(int $chatId): void
    {
        CurrencySubscriber::where('chat_id', $chatId)->update(['is_active' => false]);
        TelegramNotifier::send($chatId, '❌ Вы отписаны от ежедневной сводки');
    }

    private function sendNbrb(int $chatId): void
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

        TelegramNotifier::send($chatId, implode("\n", $lines));
    }

    private function sendBvfb(int $chatId): void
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

        TelegramNotifier::send($chatId, implode("\n", $lines));
    }

    private function sendBest(int $chatId, string $text): void
    {
        $parts = explode(' ', $text);
        $abbr = strtoupper($parts[1] ?? 'USD');
        $action = $parts[2] ?? 'buy';

        $currency = Currency::where('abbreviation', $abbr)->first();
        if (!$currency) {
            TelegramNotifier::send($chatId, "Валюта {$abbr} не найдена");
            return;
        }

        $column = $action === 'sell' ? 'sell_rate' : 'buy_rate';
        $order = $action === 'sell' ? 'asc' : 'desc';

        $bests = BankRate::where('currency_id', $currency->id)
            ->where('city', 'Минск')
            ->whereNotNull($column)
            ->orderBy($column, $order)
            ->limit(5)
            ->get();

        if (!$bests) {
            TelegramNotifier::send($chatId, "Нет данных");
            return;
        }

        $label = $action === 'sell' ? 'продажи' : 'покупки';
        $msg = "🏆 Лучшие курс {$label} {$abbr}:\n";
        foreach ($bests as $best) {
            $msg = $msg . number_format($best->$column, 4) . " BYN - " 
            . "🏦 {$best->bank_name}, " 
            . "📍 <a href=\"{$best->url}\">{$best->address}</a>"
            . ", 🕒 " . $best->updated_at->format('d.m.Y H:i') . "\n\n";
        }

        TelegramNotifier::send($chatId, $msg, ['parse_mode' => 'HTML']);
    }
}
