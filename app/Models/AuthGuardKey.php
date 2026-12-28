<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuthGuardKey extends Model
{
    public const STATUS_ACTIVE = 'active';
    public const STATUS_GRACE = 'grace';
    public const STATUS_REVOKED = 'revoked';

    protected $table = 'auth_guard_keys';

    protected $fillable = [
        'kid',
        'public_key',
        'secret_key_encrypted',
        'status',
        'activated_at',
        'grace_until',
        'revoked_at',
    ];

    protected $hidden = [
        'secret_key_encrypted',
    ];

    protected $casts = [
        'activated_at' => 'datetime',
        'grace_until' => 'datetime',
        'revoked_at' => 'datetime',
    ];

    public function isUsableForVerification(): bool
    {
        if ($this->status === self::STATUS_ACTIVE) {
            return true;
        }

        if ($this->status === self::STATUS_GRACE) {
            return $this->grace_until === null || $this->grace_until->isFuture();
        }

        return false;
    }

    /**
     * Public JWK representation exposed via JWKS endpoint.
     *
     * @return array<string, string>
     */
    public function toJwk(): array
    {
        return [
            'kid' => $this->kid,
            'kty' => 'OKP',
            'crv' => 'Ed25519',
            'alg' => 'EdDSA',
            'use' => 'sig',
            'x' => $this->public_key,
            'status' => $this->status,
        ];
    }
}
