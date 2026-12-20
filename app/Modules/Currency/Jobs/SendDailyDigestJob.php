<?php

namespace App\Modules\Currency\Jobs;

use App\Modules\Currency\Models\CurrencySubscriber;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class SendDailyDigestJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function handle(): void
    {
        $subscribers = CurrencySubscriber::where('is_active', true)->pluck('chat_id');

        foreach ($subscribers as $chatId) {
            SendDigestToChatJob::dispatch($chatId);
        }
    }
}
