<?php

namespace Packages\Messenger\Events;

use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Broadcasting\InteractsWithSockets;
use Packages\Messenger\Models\MsgMessage;

class MessageSeenEvent implements ShouldBroadcast
{
    use Dispatchable, SerializesModels, InteractsWithSockets;

    public $message;

    public function __construct(MsgMessage $message)
    {
        $this->message = $message;
    }

    public function broadcastOn()
    {
        return new PrivateChannel('chat.' . $this->message->msg_conversation_id);
    }

    public function broadcastAs()
    {
        return 'message.seen';
    }

    public function broadcastWith()
    {
        return [
            'id' => $this->message->id,
            'seen' => $this->message->seen,
            'from' => $this->message->from,
            'to' => $this->message->to,

        ];
    }
}
