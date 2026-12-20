<?php

namespace App\Modules\Currency\Services;

use App\Modules\Currency\Jobs\SendTelegramMessageJob;

class TelegramNotifier
{
    public static function send(int $chatId, string $text, array $options = []): void
    {
        SendTelegramMessageJob::dispatch($chatId, $text, $options);
    }
}
