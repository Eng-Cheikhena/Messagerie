<?php

namespace Dcs\Messenger\Events;

use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Dcs\Messenger\Models\MsgMessage;
use Illuminate\Support\Facades\Crypt;


class NewMessageEvent implements ShouldBroadcast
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
        return 'message.new';
    }

    public function broadcastWith()
    {
        return [
            'id' => $this->message->id,
            'message' => $this->message->message,
            'created_at' => $this->message->created_at->toDateTimeString(),
            'from' => $this->message->from,
            'to' => $this->message->to,
            'seen' => $this->message->seen,
            'delivered_at' => $this->message->delivered_at ? $this->message->delivered_at->toDateTimeString() : null,
            'cryptedId' => Crypt::encryptString($this->message->msg_conversation_id),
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
