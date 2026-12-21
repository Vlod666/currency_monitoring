<?php

namespace App\Modules\Currency\Jobs;

use App\Modules\Currency\Helpers\TelegramDataBuildHelper;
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
        $lines = ["📅 Сводка на " . now()->format('d.m.Y') . "\n"];

        $lines[] = TelegramDataBuildHelper::buildNbrbData();

        $lines[] = "\n";

        $lines[] = TelegramDataBuildHelper::buildBvfbData();

        $lines[] = "\n";

        $bestsBuy = TelegramDataBuildHelper::buildBestsData('USD', 'buy', 3);
        if ($bestsBuy) {
            $lines[] =$bestsBuy;
        }

        $bestsSell = TelegramDataBuildHelper::buildBestsData('USD', 'sell', 3);
        if ($bestsSell) {
            $lines[] =$bestsSell;
        }

        return implode("\n", $lines);
    }
}
