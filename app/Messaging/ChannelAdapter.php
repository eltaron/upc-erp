<?php

namespace App\Messaging;

/** Outbound messaging channel contract (WhatsApp / Telegram / stub). */
interface ChannelAdapter
{
    public function channel(): string;

    public function configured(): bool;

    /** @return array{ok:bool, status:string, provider_ref:?string, error:?string} */
    public function send(string $recipient, string $body, ?string $template = null, array $params = []): array;
}
