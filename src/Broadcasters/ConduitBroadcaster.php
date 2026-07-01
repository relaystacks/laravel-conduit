<?php

declare(strict_types=1);

namespace RelayStack\LaravelConduit\Broadcasters;

use Illuminate\Broadcasting\Broadcasters\Broadcaster;
use Illuminate\Broadcasting\Broadcasters\UsePusherChannelConventions;
use Illuminate\Support\Facades\Log;
use RelayStack\Conduit\TransportInterface;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class ConduitBroadcaster extends Broadcaster
{
    use UsePusherChannelConventions;

    public function __construct(
        private readonly TransportInterface $transport,
    ) {}

    public function auth($request): mixed
    {
        $channelName = $this->normalizeChannelName($request->channel_name);

        if (empty($request->channel_name) ||
            (str_starts_with($request->channel_name, 'private-') &&
            ! $this->retrieveUser($request, $channelName))) {
            throw new AccessDeniedHttpException;
        }

        try {
            return parent::verifyUserCanAccessChannel(
                $request, $channelName
            );
        } catch (\TypeError) {
            throw new AccessDeniedHttpException;
        }
    }

    public function validAuthenticationResponse($request, $result): mixed
    {
        if (str_starts_with($request->channel_name, 'presence-')) {
            $user = $this->retrieveUser(
                $request,
                $this->normalizeChannelName($request->channel_name)
            );

            if ($user) {
                $broadcastIdentifier = method_exists($user, 'getAuthIdentifierForBroadcasting')
                    ? $user->getAuthIdentifierForBroadcasting()
                    : $user->getAuthIdentifier();
            } else {
                $broadcastIdentifier = $result['id'] ?? ('guest-' . random_int(100000, 999999));
            }

            return json_encode([
                'channel_data' => [
                    'user_id'   => $broadcastIdentifier,
                    'user_info' => $result,
                ],
            ]);
        }

        return json_encode($result);
    }

    public function broadcast(array $channels, $event, array $payload = []): void
    {
        foreach ($channels as $channel) {
            $channelName = is_object($channel) ? $channel->name : (string) $channel;
            $success = $this->transport->send($channelName, $event, $payload);

            if (! $success) {
                Log::warning('[LaravelConduit] Failed to broadcast event.', [
                    'channel' => $channelName,
                    'event'   => $event,
                ]);
            }
        }
    }
}
