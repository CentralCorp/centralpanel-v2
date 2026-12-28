<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CdnSyncedFile extends Model
{
    public $timestamps = false;

    protected $table = 'cdn_synced_files';

    protected $fillable = [
        'scope',
        'kind',
        'relative_path',
        'size',
        'hash',
        'remote_key',
        'synced_at',
    ];

    protected function casts(): array
    {
        return [
            'size' => 'integer',
            'synced_at' => 'datetime',
        ];
    }
}
