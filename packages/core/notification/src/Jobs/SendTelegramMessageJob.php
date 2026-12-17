<?php

namespace Core\Notification\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SendTelegramMessageJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 2;
    public $timeout = 15;

    public function __construct(
        protected string $chatId,
        protected string $message
    ) {
        // Avoid running while the caller still holds an open DB transaction.
        $this->afterCommit();
    }

    public function handle(): void
    {
        Log::info('Telegram Job Started for chat: ' . $this->chatId);
        try {
            $botToken = config('services.telegram.bot_token');
            if (blank($botToken)) {
                Log::warning('Telegram bot token not configured');
                return;
            }
            $url = "https://api.telegram.org/bot{$botToken}/sendMessage";

            $response = Http::timeout(10)->post($url, [
                'chat_id'    => $this->chatId,
                'text'       => $this->message,
                'parse_mode' => 'HTML',
            ]);

            if ($response->failed()) {
                Log::error('Telegram API request failed', ['status' => $response->status()]);
            }
        } catch (\Throwable $e) {
            Log::error('SendTelegramMessageJob failed', ['exception' => get_class($e)]);
        }
    }
}