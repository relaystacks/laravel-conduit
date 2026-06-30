<?php

declare(strict_types=1);

namespace RelayStack\LaravelConduit\Broadcasters;

use Illuminate\Broadcasting\Broadcasters\Broadcaster;
use Illuminate\Support\Facades\Log;
use RelayStack\Conduit\TransportInterface;

class ConduitBroadcaster extends Broadcaster
{
    public function __construct(
        private readonly TransportInterface $transport,
    ) {}

    public function auth($request): mixed
    {
        return null;
    }

    public function validAuthenticationResponse($request, $result): mixed
    {
        return null;
    }

    /**
     * @param array<int, string>   $channels
     * @param array<string, mixed> $payload
     */
    public function broadcast(array $channels, $event, array $payload = []): void
    {
        foreach ($channels as $channel) {
            $success = $this->transport->send($channel, $event, $payload);

            if (! $success) {
                Log::warning('[LaravelConduit] Failed to broadcast event.', [
                    'channel' => $channel,
                    'event'   => $event,
                ]);
            }
        }
    }
}
