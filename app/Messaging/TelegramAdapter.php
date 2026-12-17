<?php

namespace App\Messaging;

use Illuminate\Support\Facades\Http;

/** Telegram Bot API adapter. Config: TELEGRAM_BOT_TOKEN. */
class TelegramAdapter implements ChannelAdapter
{
    public function channel(): string
    {
        return 'telegram';
    }

    public function configured(): bool
    {
        return (string) config('saas.messaging.telegram.bot_token', '') !== '';
    }

    public function send(string $recipient, string $body, ?string $template = null, array $params = []): array
    {
        if (! $this->configured()) {
            return (new StubAdapter('telegram'))->send($recipient, $body, $template, $params);
        }
        try {
            $response = Http::timeout(20)->post(
                'https://api.telegram.org/bot'.config('saas.messaging.telegram.bot_token').'/sendMessage',
                ['chat_id' => $recipient, 'text' => $body, 'parse_mode' => 'HTML']
            );
            if ($response->successful() && $response->json('ok')) {
                return ['ok' => true, 'status' => 'sent',
                    'provider_ref' => (string) $response->json('result.message_id'), 'error' => null];
            }

            return ['ok' => false, 'status' => 'failed', 'provider_ref' => null,
                'error' => 'Telegram API '.$response->status().': '.mb_substr($response->body(), 0, 500)];
        } catch (\Throwable $e) {
            return ['ok' => false, 'status' => 'failed', 'provider_ref' => null, 'error' => $e->getMessage()];
        }
    }
}
