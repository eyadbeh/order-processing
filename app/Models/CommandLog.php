<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CommandLog extends Model
{
    protected $fillable = [
        'user_id',
        'action',
        'command_type',
        'status',
        'handler',
        'message',
        'context',
    ];

    protected $casts = [
        'context' => 'array',
    ];
}
