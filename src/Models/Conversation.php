<?php

namespace Packages\Messenger\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Packages\Messenger\Models\MsgMessage;

class Conversation extends Model
{
    use SoftDeletes;

    protected $table = 'msg_conversations';

    protected $fillable = [
        'sender_id',
        'sender_type',
        'receiver_id',
        'sender_type',
        'sender_sys_user_id',
        'receiver_sys_user_id',
    ];

    public function messages()
    {
        return $this->hasMany(MsgMessage::class, 'msg_conversation_id');
    }

    public function sender()
    {
        return $this->belongsTo(\Packages\Messenger\Models\SysUser::class, 'sender_id');
    }

    public function receiver()
    {
        return $this->belongsTo(\Packages\Messenger\Models\SysUser::class, 'receiver_id');
    }
}
