<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuthGuardEvent extends Model
{
    public const EVENT_TICKET_ISSUED = 'ticket_issued';
    public const EVENT_TICKET_DENIED = 'ticket_denied';
    public const EVENT_VERIFY_OK = 'verify_ok';
    public const EVENT_VERIFY_DENIED = 'verify_denied';
    public const EVENT_KEY_ROTATED = 'key_rotated';
    public const EVENT_MANIFEST_SYNCED = 'manifest_synced';

    public $timestamps = false;

    protected $table = 'auth_guard_events';

    protected $fillable = [
        'event',
        'instance_slug',
        'username',
        'uuid',
        'provider',
        'launcher_version',
        'binary_hash',
        'jti',
        'reason',
        'ip_hash',
        'created_at',
    ];

    protected $casts = [
        'created_at' => 'datetime',
    ];
}
