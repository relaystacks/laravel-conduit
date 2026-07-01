<?php

declare(strict_types=1);

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Queue\SerializesModels;

/**
 * Development example -- not part of the published package.
 *
 * Demonstrates a simple broadcast event for testing the conduit driver.
 * Usage: Event::dispatch(new TestBroadcast('hello'))
 */
class TestBroadcast implements ShouldBroadcastNow
{
    use SerializesModels;

    public function __construct(
        public readonly string $message,
        public readonly bool   $private = false,
    ) {}

    /** @return array<int, Channel> */
    public function broadcastOn(): array
    {
        return $this->private
            ? [new PrivateChannel('test-private')]
            : [new Channel('test-public')];
    }

    public function broadcastAs(): string
    {
        return 'TestBroadcast';
    }

    /** @return array<string, mixed> */
    public function broadcastWith(): array
    {
        return ['message' => $this->message];
    }
}
