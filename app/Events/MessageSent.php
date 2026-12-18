<?php

namespace App\Events;

use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;

/**
 * Tells the other person's open chat page that a message arrived. It carries only ids: the page then fetches the
 * message itself, so the text never passes through Pusher. Sent at once, without a queue.
 */
class MessageSent implements ShouldBroadcastNow
{
    public function __construct(public readonly int $recipientId, public readonly int $conversationId) {}

    public function broadcastOn(): PrivateChannel
    {
        return new PrivateChannel("user.{$this->recipientId}");
    }

    public function broadcastAs(): string
    {
        return 'message';
    }

    public function broadcastWith(): array
    {
        return ['conversation' => $this->conversationId];
    }
}
