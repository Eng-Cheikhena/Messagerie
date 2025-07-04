<?php

namespace Packages\Messenger\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class MsgFilesType extends Model
{
    use SoftDeletes;

    protected $table = 'msg_files_types';

    protected $fillable = [
        'Libelle',
        'mimes',
        'max_size',
        'icon',
    ];

    public function files()
    {
        return $this->hasMany(MsgMessagesFile::class, 'msg_files_type_id');
    }
}

