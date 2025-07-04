<?php

namespace Packages\Messenger\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Packages\Messenger\Models\MsgMessage;

class NewMessageSent implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $message;

    public function __construct(MsgMessage $message)
    {
        $this->message = $message;
    }

    public function broadcastOn()
    {
        return [
            new Channel('chat.' . $this->message->msg_conversation_id),
            new PrivateChannel('App.Models.User.' . $this->message->to),
        ];
    }

    public function broadcastWith()
    {
        return [
            'id' => $this->message->id,
            'message' => $this->message->message,
            'from' => $this->message->from,
            'to' => $this->message->to,
            'msg_conversation_id' => $this->message->msg_conversation_id,
            'created_at' => $this->message->created_at->toDateTimeString(),
            'files' => $this->message->files,
            'delivered_at' => $this->message->delivered_at ? $this->message->delivered_at->toDateTimeString() : null,
            'seen' => (bool)$this->message->seen,
        ];
    }

    public function broadcastAs()
    {
        return 'new-message';
    }
}
