<?php

namespace Dcs\Messenger\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Queue\SerializesModels;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Support\Facades\Crypt;

class MessageUnseen implements ShouldBroadcast

{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $conversationId;
    public $cryptedId;
    public $toUserId;
    public $message;

    public function __construct($conversationId, $toUserId, $message)
    {
        $this->conversationId = $conversationId;
        $this->cryptedId = Crypt::encryptString($conversationId);
        $this->toUserId = $toUserId;
        $this->message = $message->only(['id', 'message', 'created_at', 'from']);
        $this->message['files'] = $message->files->map(function ($file) {
            return [
                'file_name' => $file->file_name,
                'type' => $file->type?->icon ?? 'la la-file',
                'libelle' => $file->type?->Libelle ?? 'ملف غير معروف',
            ];
        });
    }

    public function broadcastOn()
    {
        return new Channel('user.receiver' . $this->toUserId);
    }

    public function broadcastAs()
    {
        return 'unseen.message';
    }
}
