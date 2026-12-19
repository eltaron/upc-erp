<?php

namespace App\Messaging;

use Illuminate\Support\Facades\Http;

/**
 * WhatsApp Business Cloud API adapter.
 * Config: WHATSAPP_TOKEN, WHATSAPP_PHONE_NUMBER_ID, WHATSAPP_TEMPLATE_LANG.
 * Sends a template message when a template name is given (required outside
 * the 24h customer window), otherwise a free-form text message.
 */
class WhatsAppAdapter implements ChannelAdapter
{
    public function channel(): string
    {
        return 'whatsapp';
    }

    public function configured(): bool
    {
        return (string) config('saas.messaging.whatsapp.token', '') !== ''
            && (string) config('saas.messaging.whatsapp.phone_number_id', '') !== '';
    }

    public function send(string $recipient, string $body, ?string $template = null, array $params = []): array
    {
        if (! $this->configured()) {
            return (new StubAdapter('whatsapp'))->send($recipient, $body, $template, $params);
        }
        $to = preg_replace('/\D+/', '', $recipient);
        $payload = $template
            ? ['messaging_product' => 'whatsapp', 'to' => $to, 'type' => 'template',
                'template' => ['name' => $template,
                    'language' => ['code' => (string) config('saas.messaging.whatsapp.template_lang', 'ar')],
                    'components' => $params ? [['type' => 'body', 'parameters' => collect($params)
                        ->map(fn ($p) => ['type' => 'text', 'text' => (string) $p])->values()->all()]] : []]]
            : ['messaging_product' => 'whatsapp', 'to' => $to, 'type' => 'text',
                'text' => ['body' => $body]];
        try {
            $response = Http::timeout(20)
                ->withToken((string) config('saas.messaging.whatsapp.token'))
                ->post('https://graph.facebook.com/v21.0/'
                    .config('saas.messaging.whatsapp.phone_number_id').'/messages', $payload);
            if ($response->successful()) {
                return ['ok' => true, 'status' => 'sent',
                    'provider_ref' => $response->json('messages.0.id'), 'error' => null];
            }

            return ['ok' => false, 'status' => 'failed', 'provider_ref' => null,
                'error' => 'WhatsApp API '.$response->status().': '.mb_substr($response->body(), 0, 500)];
        } catch (\Throwable $e) {
            return ['ok' => false, 'status' => 'failed', 'provider_ref' => null, 'error' => $e->getMessage()];
        }
    }
}
