<?php

namespace App\Events;

use App\Models\Message;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class MessageSent implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public Message $message,
        public int $recipientId,
        public int $recipientUnreadCount,
    ) {
        $this->message->loadMissing('sender:id,name,avatar_url', 'conversation.listing.photos');
    }

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel("conversation.{$this->message->conversation_id}"),
            new PrivateChannel("user.{$this->recipientId}"),
        ];
    }

    public function broadcastAs(): string
    {
        return 'message.sent';
    }

    public function broadcastWith(): array
    {
        return [
            'conversation_id' => $this->message->conversation_id,
            'message' => [
                'id' => $this->message->id,
                'sender_id' => $this->message->sender_id,
                'sender_name' => $this->message->sender->name,
                'body' => $this->message->body,
                'attachments' => $this->message->attachments ?? [],
                'read_at' => $this->message->read_at?->toISOString(),
                'created_at' => $this->message->created_at->toISOString(),
                'created_at_human' => $this->message->created_at->format('H:i'),
            ],
            'unread_count' => $this->recipientUnreadCount,
        ];
    }
}
