<?php

namespace App\Support;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Throwable;

class AuditLogger
{
    /**
     * Record a security or administrative event in audit_logs.
     *
     * @param  array<string, mixed>|null  $metadata
     */
    public static function log(
        string $action,
        ?string $description = null,
        ?string $targetType = null,
        string|int|null $targetId = null,
        ?array $metadata = null,
        string $severity = 'info',
        ?User $user = null,
        ?string $fallbackEmail = null,
        ?Request $request = null
    ): void {
        try {
            if (!Schema::hasTable('audit_logs')) {
                return;
            }

            $req = $request ?? (app()->bound('request') ? request() : null);
            $actor = $user ?? Auth::user();
            $allowedSeverity = ['info', 'success', 'warning', 'danger'];
            $sev = in_array($severity, $allowedSeverity, true) ? $severity : 'info';

            AuditLog::query()->create([
                'user_id' => $actor?->id,
                'user_name' => $actor?->name,
                'user_email' => $actor?->email ?? $fallbackEmail,
                'action' => mb_substr($action, 0, 100),
                'severity' => $sev,
                'target_type' => $targetType !== null ? mb_substr($targetType, 0, 100) : null,
                'target_id' => $targetId !== null ? mb_substr((string) $targetId, 0, 100) : null,
                'description' => $description !== null ? mb_substr($description, 0, 2000) : null,
                'metadata' => self::scrubMetadata($metadata),
                'ip_address' => $req?->ip() ? mb_substr((string) $req->ip(), 0, 45) : null,
                'user_agent' => $req?->userAgent() ? mb_substr((string) $req->userAgent(), 0, 512) : null,
                'created_at' => now(),
            ]);
        } catch (Throwable) {
            // Never break user workflows if audit logging fails during migrations or tests.
        }
    }

    /**
     * Strip sensitive secrets from metadata payloads before persistence.
     *
     * @param  array<string, mixed>|null  $metadata
     * @return array<string, mixed>|null
     */
    private static function scrubMetadata(?array $metadata): ?array
    {
        if ($metadata === null || $metadata === []) {
            return null;
        }

        $sensitive = [
            'password',
            'password_confirmation',
            'current_password',
            'secret',
            'two_factor_secret',
            'two_factor_recovery_codes',
            'token',
            '_token',
            'api_key',
            'curseforge_api_key',
            'azuriom_api_key',
            'code',
        ];

        $out = [];
        foreach ($metadata as $k => $v) {
            $key = is_string($k) ? strtolower($k) : (string) $k;
            if (in_array($key, $sensitive, true)) {
                $out[$k] = '[redacted]';
            } elseif (is_array($v)) {
                $out[$k] = self::scrubMetadata($v);
            } else {
                $out[$k] = $v;
            }
        }

        return $out;
    }
}
