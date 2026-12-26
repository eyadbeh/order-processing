<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CommandHistory extends Model
{
    protected $fillable = [
        'user_id',
        'command_type',
        'payload',
        'status',
        'result_reference',
    ];

    protected $casts = [
        'payload' => 'array',
    ];
}
