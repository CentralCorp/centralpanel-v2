<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuthGuardServerToken extends Model
{
    protected $table = 'auth_guard_server_tokens';

    protected $fillable = [
        'name',
        'instance_slug',
        'token_prefix',
        'token_hash',
        'last_used_at',
        'revoked_at',
        'created_by',
    ];

    protected $hidden = [
        'token_hash',
    ];

    protected $casts = [
        'last_used_at' => 'datetime',
        'revoked_at' => 'datetime',
        'created_by' => 'integer',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function isRevoked(): bool
    {
        return $this->revoked_at !== null;
    }

    public function allowsInstance(string $slug): bool
    {
        if ($this->instance_slug === null || $this->instance_slug === '' || $this->instance_slug === '*') {
            return true;
        }

        return strcasecmp($this->instance_slug, $slug) === 0;
    }

    /**
     * Generate and persist a new Bearer server verification token (SHA-256 hashed at rest).
     *
     * @return array{token: self, plain_text: string}
     */
    public static function generateToken(
        string $name,
        ?string $instanceSlug = null,
        ?int $createdBy = null
    ): array {
        $plainText = 'cc_ag_' . bin2hex(random_bytes(24));
        $normalizedSlug = is_string($instanceSlug) && trim($instanceSlug) !== '' && trim($instanceSlug) !== '*'
            ? trim($instanceSlug)
            : null;

        $token = self::query()->create([
            'name' => trim($name),
            'instance_slug' => $normalizedSlug,
            'token_prefix' => substr($plainText, 0, 12),
            'token_hash' => hash('sha256', $plainText),
            'created_by' => $createdBy,
        ]);

        return [
            'token' => $token,
            'plain_text' => $plainText,
        ];
    }

    public static function findActiveByPlainText(string $plainText): ?self
    {
        $trimmed = trim($plainText);
        if ($trimmed === '') {
            return null;
        }

        $token = self::query()->where('token_hash', hash('sha256', $trimmed))->first();
        if (!$token || $token->isRevoked()) {
            return null;
        }

        return $token;
    }
}
