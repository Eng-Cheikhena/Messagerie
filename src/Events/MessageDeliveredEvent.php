<?php

namespace Packages\Messenger\Events;

use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Packages\Messenger\Models\MsgMessage;

class MessageDeliveredEvent implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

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
        return 'message.delivered';
    }

    public function broadcastWith()
    {
        logger()->info('Broadcasting delivered event', ['msg_id' => $this->message->id]);

        return [
            'id' => $this->message->id,
            'message' => $this->message->message,
            'created_at' => $this->message->created_at->toDateTimeString(),
            'from' => $this->message->from,
            'to' => $this->message->to,
            'seen' => $this->message->seen,
            'delivered_at' => $this->message->delivered_at,
            'files' => $this->message->files->map(function ($file) {
                return [
                    'file_name' => $file->file_name,
                    'file_location' => $file->file_location,
                    'mime' => $file->file_mime,
                    'file_url' => asset('storage/' . $file->file_location),
                    'type' => $file->file_mime,
                ];
            })
        ];
    }
}
