<?php

namespace App\Messaging;

/** Used when a channel has no credentials: records intent, sends nothing,
 *  and says so in the delivery log (status=stub). */
class StubAdapter implements ChannelAdapter
{
    public function __construct(private string $channelName) {}

    public function channel(): string
    {
        return $this->channelName;
    }

    public function configured(): bool
    {
        return false;
    }

    public function send(string $recipient, string $body, ?string $template = null, array $params = []): array
    {
        return ['ok' => false, 'status' => 'stub', 'provider_ref' => null,
            'error' => "Channel {$this->channelName} is not configured (no credentials); message logged only."];
    }
}
