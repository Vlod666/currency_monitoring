<?php

namespace App\Console\Commands;

use App\Helpers\TelegramDataBuildHelper;
use App\Models\CurrencySubscriber;
use App\Services\TelegramNotifier;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Telegram\Bot\Api;
use Telegram\Bot\Exceptions\TelegramResponseException;
use Throwable;

#[Signature('app:currency-telegram-poll')]
#[Description('launch currency-telegram-poll')]
class CurrencyTelegramPoll extends Command
{
    private const HELP_TEXT = "Доступные команды:\n"
        . "/nbrb — курс НБРБ\n"
        . "/bvfb — биржевые торги\n"
        . "/best usd buy — лучший курс покупки USD\n"
        . "/best usd sell — лучший курс продажи USD\n"
        . "/chart usd — график НБРБ USD\n"
        . "/subscribe — подписаться на ежедневную сводку\n"
        . "/unsubscribe — отписаться";

    public function handle(): void
    {
        $telegram = new Api(env('TELEGRAM_BOT_TOKEN'));
        $lastUpdateId = 0;

        $this->info('Polling started...');

        while (true) {
            try {
                $updates = $telegram->getUpdates([
                    'offset' => $lastUpdateId + 1,
                    'timeout' => 30,
                ]);

                foreach ($updates as $update) {
                    $lastUpdateId = $update->getUpdateId();

                    $this->handleUpdate($update);
                }
            } catch (TelegramResponseException $e) {
                // Ошибка Telegram API (502, 429, таймаут и т.п.)
                Log::warning('Telegram getUpdates failed', [
                    'error' => $e->getMessage(),
                    'code' => $e->getCode(),
                ]);

                sleep(5); 
            } catch (Throwable $e) {
                // Любая другая ошибка
                Log::error('Telegram polling error', [
                    'error' => $e->getMessage(),
                ]);

                sleep(5);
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
            str_starts_with($text, '/chart') => $this->sendChartNbrb($chatId, $text),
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
        TelegramNotifier::send($chatId, '✅ Вы подписаны на ежедневную сводку (13:15)');
    }

    private function unsubscribe(int $chatId): void
    {
        CurrencySubscriber::where('chat_id', $chatId)->update(['is_active' => false]);
        TelegramNotifier::send($chatId, '❌ Вы отписаны от ежедневной сводки');
    }

    private function sendNbrb(int $chatId): void
    {
        TelegramNotifier::send($chatId, TelegramDataBuildHelper::buildNbrbData());
    }

    private function sendBvfb(int $chatId): void
    {
        TelegramNotifier::send($chatId, TelegramDataBuildHelper::buildBvfbData());
    }

    private function sendBest(int $chatId, string $text): void
    {
        $parts = explode(' ', $text);
        $abbr = strtoupper($parts[1] ?? 'USD');
        $action = $parts[2] ?? 'buy';

        $bests = TelegramDataBuildHelper::buildBestsData($abbr, $action, 5);
        if (!$bests) {
            TelegramNotifier::send($chatId, "Нет данных");
            return;
        }

        TelegramNotifier::send($chatId, $bests, ['parse_mode' => 'HTML']);
    }

    private function sendChartNbrb(int $chatId, string $text): void
    {
        $parts = explode(' ', $text);
        $abbr = strtoupper($parts[1] ?? 'USD');
        $caption = "Курс $abbr за 10 дней";

        $url = TelegramDataBuildHelper::generateNbrbChart($abbr, 10);
        if (!$url) {
            TelegramNotifier::send($chatId, "Нет данных");
            return;
        }

        TelegramNotifier::sendPhoto($chatId, $url, $caption);
    }
}
