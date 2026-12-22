<?php

namespace App\Services;

use App\Jobs\SendTelegramMessageJob;
use App\Jobs\SendTelegramPhotoJob;

class TelegramNotifier
{
    public static function send(int $chatId, string $text, array $options = []): void
    {
        SendTelegramMessageJob::dispatch($chatId, $text, $options);
    }

    public static function sendPhoto(int $chatId, string $photo, string $caption): void
    {
        SendTelegramPhotoJob::dispatch($chatId, $photo, $caption);
    }
}
