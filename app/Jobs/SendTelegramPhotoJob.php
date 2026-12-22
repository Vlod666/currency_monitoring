<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Telegram\Bot\Api;

class SendTelegramPhotoJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $backoff = 60;

    public function __construct(
        public int $chatId,
        public string $photo,
        public string $caption 
    ) {}

    public function handle(): void
    {
        try {
            $telegram = new Api(env('TELEGRAM_BOT_TOKEN'));
            $telegram->sendPhoto([
                'chat_id' => $this->chatId,
                'photo' => $this->photo,
                'caption' => $this->caption,
            ]);
        } catch (\Throwable $e) {
            Log::error('Telegram sendPhoto failed', [
                'chat_id' => $this->chatId,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }
}
