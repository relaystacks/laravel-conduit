<?php

declare(strict_types=1);

namespace RelayStacks\LaravelConduit\Broadcasters;

use Illuminate\Broadcasting\Broadcasters\Broadcaster;
use Illuminate\Broadcasting\Broadcasters\UsePusherChannelConventions;
use Illuminate\Support\Facades\Log;
use RelayStacks\Conduit\TransportInterface;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

/**
 * Laravel broadcast driver that sends events to the conduit-echo relay via a Unix socket.
 *
 * Uses Pusher channel naming conventions (private-, presence- prefixes).
 * Supports both authenticated and guest users on presence channels.
 */
class ConduitBroadcaster extends Broadcaster
{
    use UsePusherChannelConventions;

    /**
     * @param  TransportInterface  $transport  The underlying transport for delivering messages
     */
    public function __construct(
        private readonly TransportInterface $transport,
    ) {}

    /**
     * Authorize a channel subscription request.
     *
     * Private channels require an authenticated user. Presence channels delegate
     * to the channel callback, which controls guest access via its type hint
     * (?User = guests allowed, User = auth required).
     *
     * @param  \Illuminate\Http\Request  $request
     * @return mixed
     *
     * @throws AccessDeniedHttpException
     */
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

    /**
     * Build the auth response for the browser.
     *
     * For presence channels, constructs channel_data with user_id and user_info.
     * Guest users receive a random "guest-NNNNNN" identifier.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  mixed  $result  Return value from the channel authorization callback
     * @return string  JSON-encoded auth response
     */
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

    /**
     * Broadcast an event to one or more channels via the transport.
     *
     * Failures are logged but not thrown.
     *
     * @param  array<int, \Illuminate\Broadcasting\Channel|string>  $channels
     * @param  string  $event
     * @param  array<string, mixed>  $payload
     */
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
