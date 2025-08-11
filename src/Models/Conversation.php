<?php

namespace Dcs\Messenger\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Dcs\Messenger\Models\MsgMessage;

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
        return $this->belongsTo(\Dcs\Admin\models\SysUser::class, 'sender_id');
    }

    public function receiver()
    {
        return $this->belongsTo(\Dcs\Admin\models\SysUser::class, 'receiver_id');
    }

    public function size()
    {
        return $this->belongsTo(\Dcs\Messenger\Models\MsgMessagesFile::class, 'file_size');
    }

    public function lastMessage()
    {
        return $this->hasOne(MsgMessage::class, 'msg_conversation_id')
            ->latestOfMany();
    }

    public function unseenCount($userId)
    {
        return $this->messages()
            ->where('to', $userId)          // الرسائل الموجهة للمستخدم الحالي
            ->whereNull('seen')             // حيث لم تُقرأ (seen = null)
            ->whereNotNull('delivered_at') // وتم تسليمها (delivered_at != null)
            ->count();
    }
}
