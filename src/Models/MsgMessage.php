<?php

namespace Dcs\Messenger\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Dcs\Messenger\Models\Conversation;

class MsgMessage extends Model
{
    use SoftDeletes;



    protected $fillable = [
        'message',
        'from',
        'to',
        'seen',
        'msg_conversation_id',
        'delivered_at',
    ];
    protected $casts = [
        'delivered_at' => 'datetime',
        'seen' => 'boolean'
    ];

    public function conversation()
    {
        return $this->belongsTo(Conversation::class);
    }

        public function sender()
    {
        return $this->belongsTo(\Dcs\Admin\models\SysUser::class, 'from');
    }

    public function receiver()
    {
        return $this->belongsTo(\Dcs\Admin\models\SysUser::class, 'to');
    }

    public function files()
    {
        return $this->hasMany(MsgMessagesFile::class, 'msg_message_id');
    }

}
