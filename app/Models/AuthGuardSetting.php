<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuthGuardSetting extends Model
{
    public const DEFAULTS = [
        'enabled' => false,
        'default_mode' => 'strict',
        'ticket_ttl_seconds' => 60,
        'min_launcher_version' => null,
        'enforce_build_manifest' => false,
        'bind_ip' => false,
        'allow_offline_fallback' => true,
        'block_azuriom_microsoft_username_collision' => true,
        'event_retention_days' => 30,
        'github_repo' => 'CentralCorp/CentralCorp-Launcher',
    ];

    protected $table = 'auth_guard_settings';

    protected $fillable = [
        'key',
        'value',
    ];

    /**
     * Load all Auth-Guard settings merged with defaults and properly typed.
     *
     * @return array{
     *     enabled: bool,
     *     default_mode: string,
     *     ticket_ttl_seconds: int,
     *     min_launcher_version: string|null,
     *     enforce_build_manifest: bool,
     *     bind_ip: bool,
     *     allow_offline_fallback: bool,
     *     block_azuriom_microsoft_username_collision: bool,
     *     event_retention_days: int,
     *     github_repo: string
     * }
     */
    public static function allTyped(): array
    {
        $rows = self::query()->pluck('value', 'key')->all();

        $defaultMode = strtolower((string) ($rows['default_mode'] ?? self::DEFAULTS['default_mode']));
        if (!in_array($defaultMode, ['strict', 'permissive'], true)) {
            $defaultMode = 'strict';
        }

        $ttl = (int) ($rows['ticket_ttl_seconds'] ?? self::DEFAULTS['ticket_ttl_seconds']);
        $ttl = max(15, min(300, $ttl));

        $retention = (int) ($rows['event_retention_days'] ?? self::DEFAULTS['event_retention_days']);
        $retention = max(1, min(3650, $retention));

        $minVersionRaw = $rows['min_launcher_version'] ?? self::DEFAULTS['min_launcher_version'];
        $minVersion = is_string($minVersionRaw) && trim($minVersionRaw) !== '' ? trim($minVersionRaw) : null;

        $repoRaw = $rows['github_repo'] ?? self::DEFAULTS['github_repo'];
        $repo = is_string($repoRaw) && trim($repoRaw) !== '' ? trim($repoRaw) : self::DEFAULTS['github_repo'];

        return [
            'enabled' => self::toBool($rows['enabled'] ?? self::DEFAULTS['enabled']),
            'default_mode' => $defaultMode,
            'ticket_ttl_seconds' => $ttl,
            'min_launcher_version' => $minVersion,
            'enforce_build_manifest' => self::toBool($rows['enforce_build_manifest'] ?? self::DEFAULTS['enforce_build_manifest']),
            'bind_ip' => self::toBool($rows['bind_ip'] ?? self::DEFAULTS['bind_ip']),
            'allow_offline_fallback' => self::toBool($rows['allow_offline_fallback'] ?? self::DEFAULTS['allow_offline_fallback']),
            'block_azuriom_microsoft_username_collision' => self::toBool($rows['block_azuriom_microsoft_username_collision'] ?? self::DEFAULTS['block_azuriom_microsoft_username_collision']),
            'event_retention_days' => $retention,
            'github_repo' => $repo,
        ];
    }

    /**
     * Persist multiple Auth-Guard settings atomically.
     *
     * @param  array<string, mixed>  $values
     */
    public static function setMany(array $values): void
    {
        foreach ($values as $key => $value) {
            if (!array_key_exists($key, self::DEFAULTS)) {
                continue;
            }

            $stored = match (true) {
                is_bool($value) => $value ? '1' : '0',
                $value === null => null,
                default => (string) $value,
            };

            self::query()->updateOrCreate(['key' => $key], ['value' => $stored]);
        }
    }

    private static function toBool(mixed $value): bool
    {
        if (is_bool($value)) {
            return $value;
        }

        return in_array(strtolower(trim((string) $value)), ['1', 'true', 'yes', 'on'], true);
    }
}
