<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuthGuardTicket extends Model
{
    public $timestamps = false;

    protected $table = 'auth_guard_tickets';

    protected $fillable = [
        'jti',
        'kid',
        'instance_slug',
        'uuid',
        'username',
        'provider',
        'launcher_version',
        'binary_hash',
        'ip_hash',
        'issued_at',
        'expires_at',
        'consumed_at',
        'revoked_at',
        'consumed_by_token_id',
    ];

    protected $casts = [
        'issued_at' => 'datetime',
        'expires_at' => 'datetime',
        'consumed_at' => 'datetime',
        'revoked_at' => 'datetime',
        'consumed_by_token_id' => 'integer',
    ];

    public function consumedByToken(): BelongsTo
    {
        return $this->belongsTo(AuthGuardServerToken::class, 'consumed_by_token_id');
    }
}
