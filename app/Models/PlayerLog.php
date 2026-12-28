<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PlayerLog extends Model
{
    protected $table = 'player_logs';

    protected $fillable = [
        'report_id',
        'source',
        'instance_slug',
        'launcher_version',
        'mc_version',
        'loader',
        'os',
        'content',
        'size_bytes',
    ];

    protected $casts = [
        'size_bytes' => 'integer',
    ];
}
