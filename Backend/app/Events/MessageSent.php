<?php

namespace App\Events;

use App\Models\Message;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class MessageSent implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public Message $message;
    public int $conversationId;
    public int $receiverId;

    /**
     * Create a new event instance.
     */
    public function __construct(Message $message, int $receiverId)
    {
        $this->message = $message;
        $this->conversationId = $message->conversation_id;
        $this->receiverId = $receiverId;
    }

    public function broadcastOn(): array
    {
        return [new PrivateChannel('conversation.' . $this->receiverId)];
    }

    public function broadcastWith(): array
    {
        $sender = $this->message->sender;

        return [
            'id' => $this->message->id,
            'conversation_id' => $this->conversationId,
            'sender_id' => $this->message->sender_id,
            'sender' => [
                'id' => $sender?->id,
                'name' => $sender?->name,
                'profile_image_url' => $sender?->profile_image_url,
            ],
            'type' => $this->message->type,
            'message' => $this->message->message,
            'is_read' => $this->message->is_read,
            'sparring_id' => $this->message->sparring_id,
            'created_at' => $this->message->created_at,
        ];
    }

    public function broadcastAs(): string
    {
        return 'message.sent';
    }
}
