<?php

namespace App\Modules\Currency\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Telegram\Bot\Api;

class SendTelegramMessageJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $backoff = 60;

    public function __construct(
        public int $chatId,
        public string $text,
        public array $options = [] 
    ) {}

    public function handle(): void
    {
        try {
            $telegram = new Api(env('TELEGRAM_BOT_TOKEN'));
            $telegram->sendMessage(array_merge([
                'chat_id' => $this->chatId,
                'text' => $this->text,
            ], $this->options));
        } catch (\Throwable $e) {
            Log::error('Telegram sendMessage failed', [
                'chat_id' => $this->chatId,
                'error' => $e->getMessage(),
            ]);
            throw $e; // чтобы очередь повторила попытку
        }
    }
}
