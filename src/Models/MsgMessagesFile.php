<?php

namespace Packages\Messenger\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class MsgMessagesFile extends Model
{
    use SoftDeletes;

    protected $table = 'msg_messages_files';

    protected $fillable = [
        'msg_message_id',
        'file_name',
        'file_location',
        'file_size',
        'file_extension',
        'msg_files_type_id',
    ];

    public function message()
    {
        return $this->belongsTo(MsgMessage::class, 'msg_message_id');
    }

    public function type()
    {
        return $this->belongsTo(MsgFilesType::class, 'msg_files_type_id');
    }
}
