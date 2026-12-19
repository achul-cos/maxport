<?php

namespace App\Events;

use App\Models\Message;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;

// "Now" = dikirim langsung, tidak menunggu queue worker.
class MessageSent implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets;

    public function __construct(public Message $message) {}

    public function broadcastOn(): array
    {
        $conversation = $this->message->conversation;
        $recipientId = (int) $this->message->sender_id === (int) $conversation->buyer_id
            ? $conversation->exporter_id
            : $conversation->buyer_id;

        return [
            new PrivateChannel('conversations.'.$conversation->id), // ruang chat
            new PrivateChannel('users.'.$recipientId),              // badge & kotak masuk
        ];
    }

    public function broadcastAs(): string
    {
        return 'message.sent';
    }

    public function broadcastWith(): array
    {
        return $this->message->toChatArray();
    }
}
