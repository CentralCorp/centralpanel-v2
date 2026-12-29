<?php

namespace App\Services;

use App\Models\AuthGuardEvent;
use App\Models\AuthGuardKey;
use App\Models\AuthGuardManifest;
use App\Models\AuthGuardServerToken;
use App\Models\AuthGuardSetting;
use App\Models\AuthGuardTicket;
use App\Models\Instance;
use App\Models\MicrosoftPlayer;
use App\Models\OptionsGeneral;
use App\Models\OptionsSecurity;
use App\Models\OptionsWhitelist;
use App\Models\OptionsWhitelistRole;
use App\Models\PanelRole;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use RuntimeException;

class AuthGuardService
{
    public const TICKET_PREFIX = 'ccag1';
    public const PROTOCOL_VERSION = 1;
    public const CLOCK_LEEWAY_SECONDS = 5;

    /** @var array<string, mixed>|null */
    private ?array $settingsCache = null;

    public static function base64UrlEncode(string $binary): string
    {
        return rtrim(strtr(base64_encode($binary), '+/', '-_'), '=');
    }

    public static function base64UrlDecode(string $encoded): ?string
    {
        if ($encoded === '' || preg_match('/^[A-Za-z0-9_-]+$/', $encoded) !== 1) {
            return null;
        }

        $remainder = strlen($encoded) % 4;
        if ($remainder === 1) {
            return null;
        }

        $padded = $remainder === 0 ? $encoded : $encoded . str_repeat('=', 4 - $remainder);
        $decoded = base64_decode(strtr($padded, '-_', '+/'), true);

        return $decoded === false ? null : $decoded;
    }

    public static function computeKid(string $rawPublicKey32): string
    {
        return substr(hash('sha256', $rawPublicKey32), 0, 16);
    }

    public static function formatCanonicalUuid(string $uuid): string
    {
        $clean = strtolower(str_replace('-', '', trim($uuid)));
        if (preg_match('/^[0-9a-f]{32}$/', $clean) === 1) {
            return substr($clean, 0, 8)
                . '-' . substr($clean, 8, 4)
                . '-' . substr($clean, 12, 4)
                . '-' . substr($clean, 16, 4)
                . '-' . substr($clean, 20, 12);
        }

        return strtolower(trim($uuid));
    }

    public static function computeOfflinePlayerUuid(string $username): string
    {
        $hash = md5('OfflinePlayer:' . $username, true);
        $hash[6] = chr((ord($hash[6]) & 0x0f) | 0x30); // UUID version 3
        $hash[8] = chr((ord($hash[8]) & 0x3f) | 0x80); // RFC 4122 variant
        $hex = bin2hex($hash);

        return substr($hex, 0, 8)
            . '-' . substr($hex, 8, 4)
            . '-' . substr($hex, 12, 4)
            . '-' . substr($hex, 16, 4)
            . '-' . substr($hex, 20, 12);
    }

    public static function hashIp(?string $ip): ?string
    {
        if ($ip === null) {
            return null;
        }

        $trimmed = trim($ip);

        return $trimmed !== '' ? hash('sha256', $trimmed) : null;
    }

    public static function computeProof(string $nonce, string $ticket): string
    {
        return hash('sha256', $nonce . ':' . $ticket);
    }

    public static function isValidSha256Hex(?string $hash): bool
    {
        return is_string($hash) && preg_match('/^[0-9a-fA-F]{64}$/', trim($hash)) === 1;
    }

    public function flushSettingsCache(): void
    {
        $this->settingsCache = null;
    }

    /**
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
    public function settings(bool $fresh = false): array
    {
        if ($fresh || $this->settingsCache === null) {
            if (!Schema::hasTable('auth_guard_settings')) {
                $this->settingsCache = AuthGuardSetting::DEFAULTS;
            } else {
                $this->settingsCache = AuthGuardSetting::allTyped();
            }
        }

        return $this->settingsCache;
    }

    public function isEnabled(): bool
    {
        return (bool) $this->settings()['enabled'];
    }

    public function resolveEffectiveMode(?Instance $instance = null): string
    {
        $settings = $this->settings();
        if (!$settings['enabled']) {
            return 'off';
        }

        $instanceMode = strtolower(trim((string) ($instance?->auth_guard_mode ?? 'inherit')));
        if (in_array($instanceMode, ['strict', 'permissive', 'off'], true)) {
            return $instanceMode;
        }

        return $settings['default_mode'];
    }

    /**
     * Discovery payload embedded in /utils/api and per-instance payloads.
     *
     * @return array{
     *     enabled: bool,
     *     mode: string,
     *     min_launcher_version: string|null,
     *     enforce_build_manifest: bool,
     *     jwks_url: string,
     *     ticket_url: string
     * }
     */
    public function getDiscoveryPayload(string $baseURL, ?Instance $instance = null): array
    {
        $settings = $this->settings();
        $mode = $this->resolveEffectiveMode($instance);
        $base = rtrim($baseURL, '/');

        return [
            'enabled' => (bool) $settings['enabled'] && $mode !== 'off',
            'mode' => $mode,
            'min_launcher_version' => $settings['min_launcher_version'],
            'enforce_build_manifest' => (bool) $settings['enforce_build_manifest'],
            'block_azuriom_microsoft_username_collision' => (bool) ($settings['block_azuriom_microsoft_username_collision'] ?? true),
            'jwks_url' => $base . '/utils/auth-guard/jwks',
            'ticket_url' => $base . '/utils/auth-guard/ticket',
        ];
    }

    public function ensureActiveKey(): AuthGuardKey
    {
        $active = AuthGuardKey::query()
            ->where('status', AuthGuardKey::STATUS_ACTIVE)
            ->orderByDesc('id')
            ->first();

        if ($active) {
            return $active;
        }

        return $this->createNewActiveKey();
    }

    public function rotateKey(int $graceHours = 24): AuthGuardKey
    {
        $graceHours = max(0, min(720, $graceHours));

        $newKey = DB::transaction(function () use ($graceHours): AuthGuardKey {
            $now = Carbon::now();

            if ($graceHours > 0) {
                AuthGuardKey::query()
                    ->where('status', AuthGuardKey::STATUS_ACTIVE)
                    ->update([
                        'status' => AuthGuardKey::STATUS_GRACE,
                        'grace_until' => $now->copy()->addHours($graceHours),
                        'updated_at' => $now,
                    ]);
            } else {
                AuthGuardKey::query()
                    ->where('status', AuthGuardKey::STATUS_ACTIVE)
                    ->update([
                        'status' => AuthGuardKey::STATUS_REVOKED,
                        'grace_until' => null,
                        'revoked_at' => $now,
                        'updated_at' => $now,
                    ]);
            }

            return $this->createNewActiveKey();
        });

        $this->recordEvent(AuthGuardEvent::EVENT_KEY_ROTATED, [
            'reason' => "rotated_grace_{$graceHours}h:{$newKey->kid}",
        ]);

        return $newKey;
    }

    public function revokeKey(AuthGuardKey $key): AuthGuardKey
    {
        $now = Carbon::now();
        $key->forceFill([
            'status' => AuthGuardKey::STATUS_REVOKED,
            'grace_until' => null,
            'revoked_at' => $now,
        ])->save();

        $this->recordEvent(AuthGuardEvent::EVENT_KEY_ROTATED, [
            'reason' => "revoked:{$key->kid}",
        ]);

        return $key->fresh();
    }

    /**
     * @return array{version: int, keys: array<int, array<string, string>>}
     */
    public function getJwks(): array
    {
        $this->ensureActiveKey();
        $now = Carbon::now();

        $keys = AuthGuardKey::query()
            ->where(function ($q) use ($now) {
                $q->where('status', AuthGuardKey::STATUS_ACTIVE)
                    ->orWhere(function ($q2) use ($now) {
                        $q2->where('status', AuthGuardKey::STATUS_GRACE)
                            ->where(function ($q3) use ($now) {
                                $q3->whereNull('grace_until')
                                    ->orWhere('grace_until', '>', $now);
                            });
                    });
            })
            ->orderByDesc('activated_at')
            ->orderByDesc('id')
            ->get()
            ->map(static fn (AuthGuardKey $k): array => $k->toJwk())
            ->values()
            ->all();

        return [
            'version' => self::PROTOCOL_VERSION,
            'keys' => $keys,
        ];
    }

    /**
     * Issue a signed cc-ag-v1 ticket after authenticating upstream provider and checking policies.
     *
     * @param  array<string, mixed>  $input
     * @return array{ok: bool, http_status: int, data: array<string, mixed>}
     */
    public function issueTicket(array $input, ?string $clientIp = null): array
    {
        $settings = $this->settings(true);
        $ipHash = self::hashIp($clientIp);

        $provider = strtolower(trim((string) ($input['provider'] ?? '')));
        $accessToken = trim((string) ($input['access_token'] ?? ''));
        $instanceSlugInput = trim((string) ($input['instance'] ?? ''));
        $launcherVersion = trim((string) ($input['launcher_version'] ?? $input['lver'] ?? ''));
        $binaryHashRaw = trim((string) ($input['binary_hash'] ?? $input['bhash'] ?? ''));
        $binaryHash = $binaryHashRaw !== '' ? strtolower($binaryHashRaw) : '';
        $platform = $this->normalizePlatform((string) ($input['platform'] ?? 'any'));

        if (!$settings['enabled']) {
            return $this->denyIssue('auth_guard_disabled', 503, [
                'instance_slug' => $instanceSlugInput !== '' ? $instanceSlugInput : null,
                'provider' => $provider !== '' ? $provider : null,
                'launcher_version' => $launcherVersion !== '' ? $launcherVersion : null,
                'binary_hash' => $binaryHash !== '' ? $binaryHash : null,
                'ip_hash' => $ipHash,
            ]);
        }

        $instance = $this->resolveInstance($instanceSlugInput);
        if ($instanceSlugInput !== '' && !$instance) {
            return $this->denyIssue('instance_not_found', 404, [
                'instance_slug' => $instanceSlugInput,
                'provider' => $provider !== '' ? $provider : null,
                'launcher_version' => $launcherVersion !== '' ? $launcherVersion : null,
                'binary_hash' => $binaryHash !== '' ? $binaryHash : null,
                'ip_hash' => $ipHash,
            ]);
        }

        $effectiveSlug = $instance?->slug ?? ($instanceSlugInput !== '' ? $instanceSlugInput : 'default');
        $effectiveMode = $this->resolveEffectiveMode($instance);

        if ($effectiveMode === 'off') {
            return $this->denyIssue('auth_guard_disabled', 503, [
                'instance_slug' => $effectiveSlug,
                'provider' => $provider !== '' ? $provider : null,
                'launcher_version' => $launcherVersion !== '' ? $launcherVersion : null,
                'binary_hash' => $binaryHash !== '' ? $binaryHash : null,
                'ip_hash' => $ipHash,
            ]);
        }

        if (!in_array($provider, ['azuriom', 'microsoft', 'mojang'], true)) {
            return $this->denyIssue('invalid_provider', 422, [
                'instance_slug' => $effectiveSlug,
                'provider' => $provider !== '' ? $provider : null,
                'ip_hash' => $ipHash,
            ]);
        }

        if ($accessToken === '') {
            return $this->denyIssue('invalid_token', 401, [
                'instance_slug' => $effectiveSlug,
                'provider' => $provider,
                'launcher_version' => $launcherVersion !== '' ? $launcherVersion : null,
                'binary_hash' => $binaryHash !== '' ? $binaryHash : null,
                'ip_hash' => $ipHash,
            ]);
        }

        $authResult = $provider === 'azuriom'
            ? $this->validateAzuriomToken($accessToken)
            : $this->validateMinecraftToken($accessToken, $provider);

        if (!$authResult['ok']) {
            return $this->denyIssue($authResult['reason'], $authResult['status'], [
                'instance_slug' => $effectiveSlug,
                'username' => $authResult['username'] ?? null,
                'uuid' => $authResult['uuid'] ?? null,
                'provider' => $provider,
                'launcher_version' => $launcherVersion !== '' ? $launcherVersion : null,
                'binary_hash' => $binaryHash !== '' ? $binaryHash : null,
                'ip_hash' => $ipHash,
            ]);
        }

        $uuid = $authResult['uuid'];
        $username = $authResult['username'];
        $roleName = $authResult['role_name'];
        $roleBypassesMaintenance = (bool) ($authResult['role_bypass_maintenance'] ?? false);

        $eventMeta = [
            'instance_slug' => $effectiveSlug,
            'username' => $username,
            'uuid' => $uuid,
            'provider' => $provider,
            'launcher_version' => $launcherVersion !== '' ? $launcherVersion : null,
            'binary_hash' => $binaryHash !== '' ? $binaryHash : null,
            'ip_hash' => $ipHash,
        ];

        // Hybrid-mode Azuriom vs Microsoft/Mojang username collision protection
        if (
            $provider === 'azuriom'
            && ($settings['block_azuriom_microsoft_username_collision'] ?? true)
            && strtolower(trim((string) (OptionsGeneral::first()?->auth_mode ?? 'azuriom'))) === 'both'
            && $this->isUsernameReservedByMicrosoft($username)
        ) {
            return $this->denyIssue('username_reserved_microsoft', 403, $eventMeta);
        }

        // Global + instance maintenance check
        if (!$this->passesMaintenanceCheck($instance, $username, $uuid, $roleName, $roleBypassesMaintenance)) {
            return $this->denyIssue('maintenance', 403, $eventMeta);
        }

        // Instance whitelist check
        if ($instance && !$this->passesWhitelistCheck($instance, $username, $roleName)) {
            return $this->denyIssue('not_whitelisted', 403, $eventMeta);
        }

        // Minimum launcher version check
        if (!$this->passesMinLauncherVersion($launcherVersion, $settings['min_launcher_version'])) {
            return $this->denyIssue('launcher_outdated', 403, $eventMeta);
        }

        // Build manifest hash enforcement
        if ($settings['enforce_build_manifest']) {
            if (!$this->isAllowedBinaryHash($binaryHash, $platform)) {
                return $this->denyIssue('invalid_build_manifest', 403, $eventMeta);
            }
        } elseif ($binaryHash !== '' && !self::isValidSha256Hex($binaryHash)) {
            return $this->denyIssue('invalid_binary_hash', 422, $eventMeta);
        }

        $key = $this->ensureActiveKey();
        $secret64 = $this->decryptSecretKey($key);
        $jti = (string) Str::uuid();
        $now = Carbon::now()->getTimestamp();
        $ttl = (int) $settings['ticket_ttl_seconds'];
        $exp = $now + $ttl;

        $payload = [
            'v' => self::PROTOCOL_VERSION,
            'kid' => $key->kid,
            'jti' => $jti,
            'sub' => $uuid,
            'name' => $username,
            'provider' => $provider,
            'instance' => $effectiveSlug,
            'lver' => $launcherVersion,
            'bhash' => $binaryHash,
            'iat' => $now,
            'exp' => $exp,
        ];

        if ($settings['bind_ip'] && $ipHash !== null) {
            $payload['ip_hash'] = $ipHash;
        }

        $ticket = $this->signPayload($payload, $secret64);

        AuthGuardTicket::query()->create([
            'jti' => $jti,
            'kid' => $key->kid,
            'instance_slug' => $effectiveSlug,
            'uuid' => $uuid,
            'username' => $username,
            'provider' => $provider,
            'launcher_version' => substr($launcherVersion, 0, 64),
            'binary_hash' => $binaryHash !== '' ? $binaryHash : null,
            'ip_hash' => $settings['bind_ip'] ? $ipHash : null,
            'issued_at' => Carbon::createFromTimestamp($now),
            'expires_at' => Carbon::createFromTimestamp($exp),
        ]);

        $this->recordEvent(AuthGuardEvent::EVENT_TICKET_ISSUED, array_merge($eventMeta, [
            'jti' => $jti,
        ]));

        return [
            'ok' => true,
            'http_status' => 200,
            'data' => [
                'ok' => true,
                'status' => 'ok',
                'ticket' => $ticket,
                'jti' => $jti,
                'kid' => $key->kid,
                'uuid' => $uuid,
                'sub' => $uuid,
                'username' => $username,
                'name' => $username,
                'provider' => $provider,
                'instance' => $instance->slug,
                'mode' => $effectiveMode,
                'iat' => $now,
                'exp' => $exp,
                'expires_at' => $exp,
                'ttl' => $ttl,
            ],
        ];
    }

    /**
     * Verify a cc-ag-v1 ticket presented by a game server and atomically consume it single-use.
     *
     * @param  array<string, mixed>  $input
     * @return array{ok: bool, http_status: int, data: array<string, mixed>}
     */
    public function verifyTicket(AuthGuardServerToken $serverToken, array $input): array
    {
        $settings = $this->settings(true);

        $ticket = trim((string) ($input['ticket'] ?? ''));
        $instanceInput = trim((string) ($input['instance'] ?? ''));
        $expectedInstance = $instanceInput !== '' ? $instanceInput : (string) ($serverToken->instance_slug ?? '');
        $username = trim((string) ($input['username'] ?? ''));
        $uuidInput = trim((string) ($input['uuid'] ?? ''));
        $clientIp = trim((string) ($input['client_ip'] ?? ($input['player_ip'] ?? ($input['ip'] ?? ''))));
        $ipHash = self::hashIp($clientIp !== '' ? $clientIp : null);
        $nonce = (string) ($input['nonce'] ?? '');
        $proof = trim((string) ($input['proof'] ?? ''));
        $platform = $this->normalizePlatform((string) ($input['platform'] ?? 'any'));

        // Check server token scope against requested instance
        if ($expectedInstance !== '' && !$serverToken->allowsInstance($expectedInstance)) {
            return $this->denyVerify('token_scope_mismatch', 403, [
                'instance_slug' => $expectedInstance,
                'username' => $username !== '' ? $username : null,
                'ip_hash' => $ipHash,
            ]);
        }

        if ($ticket === '' || $username === '') {
            return $this->denyVerify('invalid_request', 422, [
                'instance_slug' => $expectedInstance !== '' ? $expectedInstance : null,
                'username' => $username !== '' ? $username : null,
                'ip_hash' => $ipHash,
            ]);
        }

        $parsed = $this->parseTicket($ticket);
        if (!$parsed['ok']) {
            return $this->denyVerify($parsed['reason'], 403, [
                'instance_slug' => $expectedInstance !== '' ? $expectedInstance : null,
                'username' => $username,
                'ip_hash' => $ipHash,
            ]);
        }

        $payload = $parsed['payload'];
        $signedMessage = $parsed['signed_message'];
        $signature = $parsed['signature'];

        $jti = (string) $payload['jti'];
        $kid = (string) $payload['kid'];
        $ticketInstance = (string) $payload['instance'];
        $ticketName = (string) $payload['name'];
        $ticketSub = (string) $payload['sub'];
        $ticketProvider = (string) $payload['provider'];
        $ticketLver = (string) $payload['lver'];
        $ticketBhash = strtolower((string) $payload['bhash']);
        $iat = (int) $payload['iat'];
        $exp = (int) $payload['exp'];

        $eventMeta = [
            'instance_slug' => $ticketInstance,
            'username' => $username,
            'uuid' => $uuidInput !== '' ? self::formatCanonicalUuid($uuidInput) : $ticketSub,
            'provider' => $ticketProvider,
            'launcher_version' => $ticketLver !== '' ? $ticketLver : null,
            'binary_hash' => $ticketBhash !== '' ? $ticketBhash : null,
            'jti' => $jti,
            'ip_hash' => $ipHash,
        ];

        // Server token scope against the ticket's own instance
        if (!$serverToken->allowsInstance($ticketInstance)) {
            return $this->denyVerify('token_scope_mismatch', 403, $eventMeta);
        }

        // Key lookup & usability check
        $key = AuthGuardKey::query()->where('kid', $kid)->first();
        if (!$key) {
            return $this->denyVerify('unknown_key', 403, $eventMeta);
        }
        if (!$key->isUsableForVerification()) {
            return $this->denyVerify('key_revoked', 403, $eventMeta);
        }

        $publicKey = self::base64UrlDecode($key->public_key);
        if ($publicKey === null || strlen($publicKey) !== SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES) {
            return $this->denyVerify('invalid_public_key', 500, $eventMeta);
        }

        if (!sodium_crypto_sign_verify_detached($signature, $signedMessage, $publicKey)) {
            return $this->denyVerify('invalid_signature', 403, $eventMeta);
        }

        // Timestamp checks with leeway
        $now = Carbon::now()->getTimestamp();
        if ($exp + self::CLOCK_LEEWAY_SECONDS < $now) {
            return $this->denyVerify('ticket_expired', 403, $eventMeta);
        }
        if ($iat - self::CLOCK_LEEWAY_SECONDS > $now) {
            return $this->denyVerify('ticket_not_yet_valid', 403, $eventMeta);
        }

        // Instance match
        if ($expectedInstance !== '' && strcasecmp($ticketInstance, $expectedInstance) !== 0) {
            return $this->denyVerify('instance_mismatch', 403, $eventMeta);
        }

        // Username match (case-insensitive)
        if (strcasecmp($ticketName, $username) !== 0) {
            return $this->denyVerify('username_mismatch', 403, $eventMeta);
        }

        // UUID match:
        // - In hybrid/offline-capable modes (auth_mode=both|azuriom), online-mode=false servers
        //   receive GameProfile.id=<null> during LOGIN (Forge/Fabric) or an OfflinePlayer v3 UUID
        //   (Paper/Velocity/Bungee). Accept those while still rejecting any mismatched UUID.
        // - In microsoft-only mode (online-mode=true), strictly require a matching online UUID.
        $authMode = strtolower(trim((string) (OptionsGeneral::first()?->auth_mode ?? 'azuriom')));
        $isOfflineCapableMode = in_array($authMode, ['both', 'azuriom'], true);
        if ($uuidInput !== '') {
            $canonicalProvided = self::formatCanonicalUuid($uuidInput);
            $canonicalTicket = self::formatCanonicalUuid($ticketSub);
            $matchesTicket = hash_equals($canonicalTicket, $canonicalProvided);
            $matchesOffline = $isOfflineCapableMode
                && hash_equals(self::computeOfflinePlayerUuid($username), $canonicalProvided);
            if (!$matchesTicket && !$matchesOffline) {
                return $this->denyVerify('uuid_mismatch', 403, $eventMeta);
            }
        } elseif ($ticketProvider === 'microsoft' && !$isOfflineCapableMode) {
            return $this->denyVerify('uuid_mismatch', 403, $eventMeta);
        }

        // bind_ip check (enforced when setting enabled or ticket contains ip_hash)
        $ticketIpHash = isset($payload['ip_hash']) && is_string($payload['ip_hash']) ? strtolower($payload['ip_hash']) : null;
        if ($settings['bind_ip'] || $ticketIpHash !== null) {
            if ($ipHash === null || $ticketIpHash === null || !hash_equals($ticketIpHash, $ipHash)) {
                return $this->denyVerify('ip_mismatch', 403, $eventMeta);
            }
        }

        // Optional challenge/proof check: sha256(nonce . ":" . ticket)
        if ($nonce !== '' || $proof !== '') {
            if ($nonce === '' || $proof === '') {
                return $this->denyVerify('invalid_proof', 403, $eventMeta);
            }
            $expectedProof = self::computeProof($nonce, $ticket);
            if (!hash_equals($expectedProof, strtolower($proof))) {
                return $this->denyVerify('invalid_proof', 403, $eventMeta);
            }
        }

        // Re-check minimum launcher version & build manifest at verify time
        if (!$this->passesMinLauncherVersion($ticketLver, $settings['min_launcher_version'])) {
            return $this->denyVerify('launcher_outdated', 403, $eventMeta);
        }

        if ($settings['enforce_build_manifest'] && !$this->isAllowedBinaryHash($ticketBhash, $platform)) {
            return $this->denyVerify('invalid_build_manifest', 403, $eventMeta);
        }

        // Atomic single-use consumption
        $nowCarbon = Carbon::createFromTimestamp($now);
        $affected = AuthGuardTicket::query()
            ->where('jti', $jti)
            ->whereNull('consumed_at')
            ->whereNull('revoked_at')
            ->where('expires_at', '>=', Carbon::createFromTimestamp($now - self::CLOCK_LEEWAY_SECONDS))
            ->update([
                'consumed_at' => $nowCarbon,
                'consumed_by_token_id' => $serverToken->id,
            ]);

        if ($affected === 0) {
            $existing = AuthGuardTicket::query()->where('jti', $jti)->first();
            $reason = match (true) {
                !$existing => 'ticket_not_found',
                $existing->revoked_at !== null => 'ticket_revoked',
                $existing->consumed_at !== null => 'ticket_replayed',
                default => 'ticket_expired',
            };

            return $this->denyVerify($reason, 403, $eventMeta);
        }

        $instance = Instance::query()->where('slug', $ticketInstance)->first();
        $mode = $this->resolveEffectiveMode($instance);

        $this->recordEvent(AuthGuardEvent::EVENT_VERIFY_OK, $eventMeta);

        return [
            'ok' => true,
            'http_status' => 200,
            'data' => [
                'valid' => true,
                'status' => 'ok',
                'mode' => $mode,
                'jti' => $jti,
                'kid' => $kid,
                'sub' => $ticketSub,
                'name' => $ticketName,
                'provider' => $ticketProvider,
                'instance' => $ticketInstance,
                'lver' => $ticketLver,
                'bhash' => $ticketBhash,
                'iat' => $iat,
                'exp' => $exp,
            ],
        ];
    }

    public function revokeJti(string $jti): bool
    {
        $updated = AuthGuardTicket::query()
            ->where('jti', trim($jti))
            ->whereNull('revoked_at')
            ->update(['revoked_at' => Carbon::now()]);

        return $updated > 0;
    }

    /**
     * @return array{tickets_deleted: int, events_deleted: int}
     */
    public function pruneExpired(?int $retentionDays = null): array
    {
        $settings = $this->settings();
        $days = max(1, (int) ($retentionDays ?? $settings['event_retention_days']));
        $now = Carbon::now();

        $ticketsDeleted = AuthGuardTicket::query()
            ->where('expires_at', '<', $now->copy()->subDay())
            ->delete();

        $eventsDeleted = AuthGuardEvent::query()
            ->where('created_at', '<', $now->copy()->subDays($days))
            ->delete();

        return [
            'tickets_deleted' => (int) $ticketsDeleted,
            'events_deleted' => (int) $eventsDeleted,
        ];
    }

    /**
     * Upsert build manifest entries from a single manifest object, a wrapper object with artifacts/entries, or a list.
     *
     * @param  array<mixed>  $manifest
     * @return array{synced: int, items: array<int, AuthGuardManifest>}
     */
    public function syncManifestFromArray(array $manifest, ?string $sourceUrl = null): array
    {
        $entries = $this->extractManifestEntries($manifest, $sourceUrl);
        if ($entries === []) {
            throw new RuntimeException('No valid manifest entries found.');
        }

        $items = [];
        foreach ($entries as $entry) {
            $item = AuthGuardManifest::query()->updateOrCreate(
                [
                    'version' => $entry['version'],
                    'platform' => $entry['platform'],
                    'binary_hash' => $entry['binary_hash'],
                ],
                [
                    'commit_sha' => $entry['commit_sha'],
                    'source_url' => $entry['source_url'],
                    'attestation_json' => $entry['attestation_json'],
                    'is_active' => $entry['is_active'],
                ]
            );
            $items[] = $item;
        }

        $first = $items[0];
        $this->recordEvent(AuthGuardEvent::EVENT_MANIFEST_SYNCED, [
            'launcher_version' => $first->version,
            'binary_hash' => count($items) === 1 ? $first->binary_hash : null,
            'reason' => 'synced_' . count($items),
        ]);

        return [
            'synced' => count($items),
            'items' => $items,
        ];
    }

    /**
     * Fetch and sync a manifest JSON from an HTTPS URL with SSRF protection.
     *
     * @return array{synced: int, items: array<int, AuthGuardManifest>}
     */
    public function syncManifestFromUrl(string $url): array
    {
        $currentUrl = trim($url);
        $maxRedirects = 3;
        $response = null;

        for ($hop = 0; $hop <= $maxRedirects; $hop++) {
            self::validatePublicHttpsUrl($currentUrl);

            $response = Http::timeout(15)
                ->withOptions([
                    'allow_redirects' => false,
                    'verify' => config('services.http_verify_ssl', true),
                ])
                ->acceptJson()
                ->get($currentUrl);

            if ($response->redirect()) {
                $location = (string) $response->header('Location');
                if ($location === '' || $hop === $maxRedirects) {
                    throw new RuntimeException('Manifest URL redirected too many times or lacked Location header.');
                }
                if (str_starts_with($location, '/')) {
                    $parts = parse_url($currentUrl);
                    $location = ($parts['scheme'] ?? 'https') . '://' . ($parts['host'] ?? '')
                        . (isset($parts['port']) ? ':' . $parts['port'] : '') . $location;
                }
                $currentUrl = $location;
                continue;
            }

            break;
        }

        if (!$response || !$response->successful()) {
            $status = $response ? $response->status() : 0;
            throw new RuntimeException("Failed to fetch manifest URL (HTTP {$status}).");
        }

        $json = $response->json();
        if (!is_array($json)) {
            throw new RuntimeException('Manifest URL did not return valid JSON.');
        }

        return $this->syncManifestFromArray($json, $currentUrl);
    }

    /**
     * Validate that a URL is a safe public HTTPS URL (blocks SSRF against private/loopback/reserved hosts and IPs).
     */
    public static function validatePublicHttpsUrl(string $url): void
    {
        $trimmed = trim($url);
        $parts = parse_url($trimmed);
        if (!is_array($parts) || strtolower((string) ($parts['scheme'] ?? '')) !== 'https') {
            throw new RuntimeException('URL must use HTTPS.');
        }

        if (!empty($parts['user']) || !empty($parts['pass'])) {
            throw new RuntimeException('URL must not contain embedded credentials.');
        }

        $host = strtolower(trim((string) ($parts['host'] ?? ''), '[]'));
        if ($host === '' || $host === 'localhost' || str_ends_with($host, '.local') || str_ends_with($host, '.internal')) {
            throw new RuntimeException('URL host is not allowed.');
        }

        if (filter_var($host, FILTER_VALIDATE_IP)) {
            $public = filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE);
            if ($public === false) {
                throw new RuntimeException('Private or reserved IP addresses are not allowed.');
            }

            return;
        }

        $ipv4s = @gethostbynamel($host);
        if (is_array($ipv4s)) {
            foreach ($ipv4s as $ip) {
                if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
                    throw new RuntimeException('Host resolves to a private or reserved IP address.');
                }
            }
        }

        if (function_exists('dns_get_record')) {
            $aaaaRecords = @dns_get_record($host, DNS_AAAA);
            if (is_array($aaaaRecords)) {
                foreach ($aaaaRecords as $record) {
                    $ipv6 = (string) ($record['ipv6'] ?? '');
                    if ($ipv6 !== '' && filter_var($ipv6, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
                        throw new RuntimeException('Host resolves to a private or reserved IPv6 address.');
                    }
                }
            }
        }
    }

    /**
     * Sign a payload array as ccag1.<payload_b64u>.<sig_b64u> using a raw 64-byte Ed25519 secret key.
     *
     * @param  array<string, mixed>  $payload
     */
    public function signPayload(array $payload, string $secret64Bytes): string
    {
        $json = (string) json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        $payloadB64u = self::base64UrlEncode($json);
        $signingInput = self::TICKET_PREFIX . '.' . $payloadB64u;
        $sig = sodium_crypto_sign_detached($signingInput, $secret64Bytes);

        return $signingInput . '.' . self::base64UrlEncode($sig);
    }

    /**
     * Generate an ephemeral ticket test vector using ext-sodium (useful for cross-language tests).
     *
     * @return array<string, string|int>
     */
    public static function generateTestVector(
        string $sub = '550e8400-e29b-41d4-a716-446655440000',
        string $name = 'Riptiaz',
        string $provider = 'microsoft',
        string $instance = 'survival',
        string $lver = '2.5.0',
        string $bhash = '',
        int $iat = 1798498000,
        int $ttl = 60,
        string $nonce = 'cc-vector-nonce-01'
    ): array {
        $kp = sodium_crypto_sign_keypair();
        $pk = sodium_crypto_sign_publickey($kp);
        $sk = sodium_crypto_sign_secretkey($kp);
        $kid = self::computeKid($pk);

        $payload = [
            'v' => self::PROTOCOL_VERSION,
            'kid' => $kid,
            'jti' => '11111111-2222-4333-8444-555555555555',
            'sub' => self::formatCanonicalUuid($sub),
            'name' => $name,
            'provider' => $provider,
            'instance' => $instance,
            'lver' => $lver,
            'bhash' => strtolower($bhash),
            'iat' => $iat,
            'exp' => $iat + $ttl,
        ];

        $service = new self();
        $ticket = $service->signPayload($payload, $sk);

        return [
            'public_key_b64u' => self::base64UrlEncode($pk),
            'kid' => $kid,
            'ticket' => $ticket,
            'nonce' => $nonce,
            'proof' => self::computeProof($nonce, $ticket),
            'sub' => $payload['sub'],
            'name' => $name,
            'instance' => $instance,
            'iat' => $iat,
            'exp' => $iat + $ttl,
        ];
    }

    /**
     * @param  array<string, mixed>  $meta
     */
    public function recordEvent(string $event, array $meta = []): void
    {
        if (!Schema::hasTable('auth_guard_events')) {
            return;
        }

        AuthGuardEvent::query()->create([
            'event' => substr($event, 0, 32),
            'instance_slug' => isset($meta['instance_slug']) ? substr((string) $meta['instance_slug'], 0, 100) : null,
            'username' => isset($meta['username']) ? substr((string) $meta['username'], 0, 64) : null,
            'uuid' => isset($meta['uuid']) ? substr((string) $meta['uuid'], 0, 64) : null,
            'provider' => isset($meta['provider']) ? substr((string) $meta['provider'], 0, 24) : null,
            'launcher_version' => isset($meta['launcher_version']) ? substr((string) $meta['launcher_version'], 0, 64) : null,
            'binary_hash' => isset($meta['binary_hash']) ? substr((string) $meta['binary_hash'], 0, 64) : null,
            'jti' => isset($meta['jti']) ? substr((string) $meta['jti'], 0, 64) : null,
            'reason' => isset($meta['reason']) ? substr((string) $meta['reason'], 0, 120) : null,
            'ip_hash' => isset($meta['ip_hash']) ? substr((string) $meta['ip_hash'], 0, 64) : null,
            'created_at' => Carbon::now(),
        ]);
    }

    private function createNewActiveKey(): AuthGuardKey
    {
        $keypair = sodium_crypto_sign_keypair();
        $publicKey = sodium_crypto_sign_publickey($keypair);
        $secretKey = sodium_crypto_sign_secretkey($keypair);

        return AuthGuardKey::query()->create([
            'kid' => self::computeKid($publicKey),
            'public_key' => self::base64UrlEncode($publicKey),
            'secret_key_encrypted' => Crypt::encryptString(base64_encode($secretKey)),
            'status' => AuthGuardKey::STATUS_ACTIVE,
            'activated_at' => Carbon::now(),
            'grace_until' => null,
            'revoked_at' => null,
        ]);
    }

    private function decryptSecretKey(AuthGuardKey $key): string
    {
        $decrypted = Crypt::decryptString($key->secret_key_encrypted);
        $raw = base64_decode($decrypted, true);
        if ($raw === false || strlen($raw) !== SODIUM_CRYPTO_SIGN_SECRETKEYBYTES) {
            throw new RuntimeException('Stored Auth-Guard secret key is invalid.');
        }

        return $raw;
    }

    /**
     * @return array{ok: bool, reason?: string, payload?: array<string, mixed>, signed_message?: string, signature?: string}
     */
    private function parseTicket(string $ticket): array
    {
        $parts = explode('.', $ticket);
        if (count($parts) !== 3 || $parts[0] !== self::TICKET_PREFIX) {
            return ['ok' => false, 'reason' => 'malformed_ticket'];
        }

        $payloadRaw = self::base64UrlDecode($parts[1]);
        $signature = self::base64UrlDecode($parts[2]);

        if ($payloadRaw === null || $signature === null || strlen($signature) !== SODIUM_CRYPTO_SIGN_BYTES) {
            return ['ok' => false, 'reason' => 'malformed_ticket'];
        }

        $payload = json_decode($payloadRaw, true);
        if (!is_array($payload)) {
            return ['ok' => false, 'reason' => 'malformed_ticket'];
        }

        if (($payload['v'] ?? null) !== self::PROTOCOL_VERSION) {
            return ['ok' => false, 'reason' => 'unsupported_version'];
        }

        $requiredStringKeys = ['kid', 'jti', 'sub', 'name', 'provider', 'instance'];
        foreach ($requiredStringKeys as $k) {
            if (!isset($payload[$k]) || !is_string($payload[$k]) || $payload[$k] === '') {
                return ['ok' => false, 'reason' => 'malformed_ticket'];
            }
        }

        if (!isset($payload['lver']) || !is_string($payload['lver']) || !isset($payload['bhash']) || !is_string($payload['bhash'])) {
            return ['ok' => false, 'reason' => 'malformed_ticket'];
        }

        if (!isset($payload['iat']) || !is_int($payload['iat']) || !isset($payload['exp']) || !is_int($payload['exp'])) {
            return ['ok' => false, 'reason' => 'malformed_ticket'];
        }

        return [
            'ok' => true,
            'payload' => $payload,
            'signed_message' => $parts[0] . '.' . $parts[1],
            'signature' => $signature,
        ];
    }

    /**
     * @return array{ok: bool, status?: int, reason?: string, uuid?: string|null, username?: string|null, role_name?: string|null, role_bypass_maintenance?: bool}
     */
    private function validateAzuriomToken(string $accessToken): array
    {
        $general = OptionsGeneral::first();
        $azuriomUrl = trim((string) ($general?->azuriom_url ?? ''));
        if ($azuriomUrl === '') {
            return ['ok' => false, 'status' => 503, 'reason' => 'azuriom_not_configured'];
        }

        $endpoint = rtrim($azuriomUrl, '/') . '/api/auth/verify';

        try {
            $response = Http::timeout(10)
                ->withOptions(['verify' => config('services.http_verify_ssl', true)])
                ->acceptJson()
                ->post($endpoint, ['access_token' => $accessToken]);
        } catch (\Throwable) {
            return ['ok' => false, 'status' => 401, 'reason' => 'invalid_token'];
        }

        if (!$response->successful()) {
            return ['ok' => false, 'status' => 401, 'reason' => 'invalid_token'];
        }

        $data = $response->json();
        if (!is_array($data)) {
            return ['ok' => false, 'status' => 401, 'reason' => 'invalid_token'];
        }

        $rawUuid = (string) ($data['uuid'] ?? $data['id'] ?? '');
        $username = trim((string) ($data['username'] ?? $data['name'] ?? ''));

        if ($rawUuid === '' || $username === '') {
            return ['ok' => false, 'status' => 401, 'reason' => 'invalid_token'];
        }

        $uuid = self::formatCanonicalUuid($rawUuid);
        $roleName = null;
        if (isset($data['role']) && is_array($data['role']) && !empty($data['role']['name'])) {
            $roleName = (string) $data['role']['name'];
        } elseif (isset($data['role']) && is_string($data['role'])) {
            $roleName = $data['role'];
        }

        if (!empty($data['banned'])) {
            return [
                'ok' => false,
                'status' => 403,
                'reason' => 'user_banned',
                'uuid' => $uuid,
                'username' => $username,
            ];
        }

        return [
            'ok' => true,
            'uuid' => $uuid,
            'username' => $username,
            'role_name' => $roleName,
            'role_bypass_maintenance' => false,
        ];
    }

    /**
     * @return array{ok: bool, status?: int, reason?: string, uuid?: string|null, username?: string|null, role_name?: string|null, role_bypass_maintenance?: bool}
     */
    private function validateMinecraftToken(string $accessToken, string $provider): array
    {
        try {
            $response = Http::withToken($accessToken)
                ->timeout(10)
                ->get('https://api.minecraftservices.com/minecraft/profile');
        } catch (\Throwable) {
            return ['ok' => false, 'status' => 401, 'reason' => 'invalid_token'];
        }

        if (!$response->successful()) {
            return ['ok' => false, 'status' => 401, 'reason' => 'invalid_token'];
        }

        $profile = $response->json();
        if (!is_array($profile) || empty($profile['id']) || empty($profile['name'])) {
            return ['ok' => false, 'status' => 401, 'reason' => 'invalid_token'];
        }

        $rawId = (string) $profile['id'];
        $normalizedNoHyphen = MicrosoftPlayer::normalizeUuid($rawId);
        $canonicalUuid = self::formatCanonicalUuid($rawId);
        $username = trim((string) $profile['name']);

        $player = null;
        if ($normalizedNoHyphen !== null) {
            $player = MicrosoftPlayer::query()->with('role')->where('uuid', $normalizedNoHyphen)->first();
        }
        if (!$player) {
            $player = MicrosoftPlayer::query()
                ->with('role')
                ->whereRaw('LOWER(username) = ?', [strtolower($username)])
                ->first();
        }

        if ($player && $player->isCurrentlyBanned()) {
            return [
                'ok' => false,
                'status' => 403,
                'reason' => 'user_banned',
                'uuid' => $canonicalUuid,
                'username' => $username,
            ];
        }

        return [
            'ok' => true,
            'uuid' => $canonicalUuid,
            'username' => $username,
            'role_name' => $player?->role?->name,
            'role_bypass_maintenance' => (bool) ($player?->role?->bypass_maintenance ?? false),
        ];
    }

    /**
     * Check whether a username collides with an existing local Microsoft player or an official Mojang profile.
     * Fails open (returns false) if Mojang's API is unreachable or returns 5xx/unexpected errors.
     */
    private function isUsernameReservedByMicrosoft(string $username): bool
    {
        $normalized = strtolower(trim($username));
        if ($normalized === '') {
            return false;
        }

        // 1. Check local MicrosoftPlayer records first (case-insensitive) without calling Mojang
        if (MicrosoftPlayer::query()->whereRaw('LOWER(username) = ?', [$normalized])->exists()) {
            return true;
        }

        // 2. Check cached Mojang lookup result
        $cacheKey = 'auth_guard:mojang_username:' . $normalized;
        $cached = Cache::get($cacheKey);
        if ($cached === 'reserved') {
            return true;
        }
        if ($cached === 'free') {
            return false;
        }

        // 3. Query Mojang official profile API (timeout 3s)
        $url = 'https://api.mojang.com/users/profiles/minecraft/' . rawurlencode($username);
        try {
            $response = Http::timeout(3)
                ->withOptions(['verify' => config('services.http_verify_ssl', true)])
                ->acceptJson()
                ->get($url);
        } catch (\Throwable $e) {
            Log::warning('Auth-Guard Mojang username check failed (fail-open).', [
                'username' => $username,
                'error' => $e->getMessage(),
            ]);

            return false;
        }

        $status = $response->status();
        if ($status === 200) {
            $data = $response->json();
            if (
                is_array($data)
                && is_string($data['id'] ?? null) && trim($data['id']) !== ''
                && is_string($data['name'] ?? null) && trim($data['name']) !== ''
            ) {
                Cache::put($cacheKey, 'reserved', now()->addHours(24));

                return true;
            }

            Log::warning('Auth-Guard Mojang username check returned unexpected 200 payload (fail-open).', [
                'username' => $username,
            ]);

            return false;
        }

        if ($status === 204 || $status === 404) {
            Cache::put($cacheKey, 'free', now()->addHour());

            return false;
        }

        Log::warning('Auth-Guard Mojang username check returned non-success status (fail-open).', [
            'username' => $username,
            'status' => $status,
        ]);

        return false;
    }

    private function resolveInstance(string $slug): ?Instance
    {
        if ($slug !== '') {
            return Instance::query()
                ->where('slug', $slug)
                ->where('is_enabled', true)
                ->first();
        }

        return Instance::query()
            ->where('is_enabled', true)
            ->orderByDesc('is_default')
            ->orderBy('position')
            ->orderBy('id')
            ->first();
    }

    private function passesMaintenanceCheck(
        ?Instance $instance,
        string $username,
        string $uuid,
        ?string $roleName,
        bool $roleBypassesMaintenance
    ): bool {
        $security = OptionsSecurity::first();
        $globalMaintenance = (bool) ($security?->maintenance ?? false);
        $instanceMaintenance = (bool) ($instance?->maintenance ?? false);

        if (!$globalMaintenance && !$instanceMaintenance) {
            return true;
        }

        if ($roleBypassesMaintenance) {
            return true;
        }

        $panelBypassRoles = array_map('strtolower', PanelRole::query()->where('bypass_maintenance', true)->pluck('name')->all());
        $lowerRole = $roleName !== null ? strtolower(trim($roleName)) : null;
        $lowerUser = strtolower($username);
        $lowerUuid = strtolower($uuid);
        $compactUuid = str_replace('-', '', $lowerUuid);

        if ($lowerRole !== null && in_array($lowerRole, $panelBypassRoles, true)) {
            return true;
        }

        $globalBypassRoles = array_map('strtolower', array_filter($security?->maintenance_bypass_roles ?? []));
        $globalBypassUsers = array_map('strtolower', array_filter($security?->maintenance_bypass_users ?? []));

        $matchesGlobal = ($lowerRole !== null && in_array($lowerRole, $globalBypassRoles, true))
            || in_array($lowerUser, $globalBypassUsers, true)
            || in_array($lowerUuid, $globalBypassUsers, true)
            || in_array($compactUuid, $globalBypassUsers, true);

        if ($globalMaintenance && !$matchesGlobal) {
            return false;
        }

        if ($instanceMaintenance) {
            $instBypassRoles = array_map('strtolower', array_filter($instance?->maintenance_bypass_roles ?? []));
            $instBypassUsers = array_map('strtolower', array_filter($instance?->maintenance_bypass_users ?? []));

            $matchesInstance = $matchesGlobal
                || ($lowerRole !== null && in_array($lowerRole, $instBypassRoles, true))
                || in_array($lowerUser, $instBypassUsers, true)
                || in_array($lowerUuid, $instBypassUsers, true)
                || in_array($compactUuid, $instBypassUsers, true);

            return $matchesInstance;
        }

        return true;
    }

    private function passesWhitelistCheck(Instance $instance, string $username, ?string $roleName): bool
    {
        if (!$instance->whitelist_activate) {
            return true;
        }

        $allowedUsers = array_map(
            'strtolower',
            OptionsWhitelist::query()
                ->where(function ($q) use ($instance) {
                    $q->whereNull('instance_id')->orWhere('instance_id', $instance->id);
                })
                ->pluck('users')
                ->filter()
                ->all()
        );

        if (in_array(strtolower($username), $allowedUsers, true)) {
            return true;
        }

        if ($roleName !== null && trim($roleName) !== '') {
            $allowedRoles = array_map(
                'strtolower',
                OptionsWhitelistRole::query()
                    ->where(function ($q) use ($instance) {
                        $q->whereNull('instance_id')->orWhere('instance_id', $instance->id);
                    })
                    ->pluck('role')
                    ->filter()
                    ->all()
            );

            if (in_array(strtolower(trim($roleName)), $allowedRoles, true)) {
                return true;
            }
        }

        return false;
    }

    private function passesMinLauncherVersion(string $launcherVersion, ?string $minVersion): bool
    {
        if ($minVersion === null || trim($minVersion) === '') {
            return true;
        }

        if ($launcherVersion === '') {
            return false;
        }

        $normActual = ltrim(trim($launcherVersion), 'vV');
        $normMin = ltrim(trim($minVersion), 'vV');

        return version_compare($normActual, $normMin, '>=');
    }

    private function isAllowedBinaryHash(string $binaryHash, string $platform): bool
    {
        if (!self::isValidSha256Hex($binaryHash)) {
            return false;
        }

        $hash = strtolower(trim($binaryHash));

        $query = AuthGuardManifest::query()
            ->where('is_active', true)
            ->where('binary_hash', $hash);

        if ($platform !== 'any') {
            $query->whereIn('platform', [$platform, 'any']);
        }

        return $query->exists();
    }

    private function normalizePlatform(string $platform): string
    {
        $clean = strtolower(trim($platform));
        if (in_array($clean, AuthGuardManifest::PLATFORMS, true)) {
            return $clean;
        }

        return match ($clean) {
            'win', 'win32', 'windows', 'x86_64-pc-windows-msvc' => 'windows-x64',
            'linux', 'x86_64-unknown-linux-gnu' => 'linux-x64',
            'mac', 'macos', 'darwin', 'universal-apple-darwin', 'aarch64-apple-darwin', 'x86_64-apple-darwin' => 'macos-universal',
            default => 'any',
        };
    }

    /**
     * @param  array<mixed>  $manifest
     * @return array<int, array{version: string, platform: string, binary_hash: string, commit_sha: string|null, source_url: string|null, attestation_json: string|null, is_active: bool}>
     */
    private function extractManifestEntries(array $manifest, ?string $sourceUrl = null): array
    {
        $rawList = [];
        $parentVersion = is_string($manifest['version'] ?? null) ? trim($manifest['version']) : '';
        $parentCommit = is_string($manifest['commit_sha'] ?? null) ? trim($manifest['commit_sha']) : null;
        $parentSource = is_string($manifest['source_url'] ?? null) ? trim($manifest['source_url']) : $sourceUrl;

        foreach (['artifacts', 'builds', 'entries', 'binaries'] as $listKey) {
            if (isset($manifest[$listKey]) && is_array($manifest[$listKey])) {
                $rawList = $manifest[$listKey];
                break;
            }
        }

        if ($rawList === []) {
            if (array_is_list($manifest)) {
                $rawList = $manifest;
            } elseif (isset($manifest['binary_hash']) || isset($manifest['sha256'])) {
                $rawList = [$manifest];
            }
        }

        $entries = [];
        foreach ($rawList as $item) {
            if (!is_array($item)) {
                continue;
            }

            $version = trim((string) ($item['version'] ?? $parentVersion));
            $hash = strtolower(trim((string) ($item['binary_hash'] ?? $item['sha256'] ?? '')));
            if ($version === '' || !self::isValidSha256Hex($hash)) {
                continue;
            }

            $platform = $this->normalizePlatform((string) ($item['platform'] ?? 'any'));
            $commit = $item['commit_sha'] ?? $parentCommit;
            $itemSource = $item['source_url'] ?? $parentSource;
            $attestation = $item['attestation_json'] ?? ($item['attestation'] ?? null);
            $attestationJson = match (true) {
                is_array($attestation) => (string) json_encode($attestation, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                is_string($attestation) && trim($attestation) !== '' => trim($attestation),
                default => null,
            };

            $entries[] = [
                'version' => substr($version, 0, 64),
                'platform' => $platform,
                'binary_hash' => $hash,
                'commit_sha' => is_string($commit) && trim($commit) !== '' ? substr(trim($commit), 0, 64) : null,
                'source_url' => is_string($itemSource) && trim($itemSource) !== '' ? trim($itemSource) : null,
                'attestation_json' => $attestationJson,
                'is_active' => array_key_exists('is_active', $item) ? (bool) $item['is_active'] : true,
            ];
        }

        return $entries;
    }

    /**
     * @param  array<string, mixed>  $meta
     * @return array{ok: false, http_status: int, data: array<string, mixed>}
     */
    private function denyIssue(string $reason, int $httpStatus, array $meta = []): array
    {
        $this->recordEvent(AuthGuardEvent::EVENT_TICKET_DENIED, array_merge($meta, [
            'reason' => $reason,
        ]));

        return [
            'ok' => false,
            'http_status' => $httpStatus,
            'data' => [
                'status' => 'error',
                'reason' => $reason,
                'message' => $this->reasonMessage($reason),
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $meta
     * @return array{ok: false, http_status: int, data: array<string, mixed>}
     */
    private function denyVerify(string $reason, int $httpStatus, array $meta = []): array
    {
        $this->recordEvent(AuthGuardEvent::EVENT_VERIFY_DENIED, array_merge($meta, [
            'reason' => $reason,
        ]));

        return [
            'ok' => false,
            'http_status' => $httpStatus,
            'data' => [
                'valid' => false,
                'status' => 'error',
                'reason' => $reason,
                'message' => $this->reasonMessage($reason),
            ],
        ];
    }

    private function reasonMessage(string $reason): string
    {
        return match ($reason) {
            'auth_guard_disabled' => 'Auth-Guard is disabled.',
            'instance_not_found' => 'Instance not found.',
            'invalid_provider' => 'Unsupported authentication provider.',
            'invalid_token' => 'Authentication token is invalid.',
            'azuriom_not_configured' => 'Azuriom URL is not configured.',
            'user_banned' => 'Account is banned.',
            'username_reserved_microsoft' => 'This username belongs to an official Microsoft account. Please sign in with Microsoft or choose another username.',
            'maintenance' => 'Maintenance mode is active.',
            'not_whitelisted' => 'Player is not whitelisted for this instance.',
            'launcher_outdated' => 'Launcher version is outdated.',
            'invalid_build_manifest' => 'Launcher build hash is not authorized.',
            'invalid_binary_hash' => 'Binary hash must be a 64-character SHA-256 hex string.',
            'token_scope_mismatch' => 'Server token is not authorized for this instance.',
            'invalid_request' => 'Missing required verification fields.',
            'malformed_ticket' => 'Ticket format is invalid.',
            'unsupported_version' => 'Unsupported ticket protocol version.',
            'unknown_key' => 'Signing key not found.',
            'key_revoked' => 'Signing key has been revoked or expired.',
            'invalid_signature' => 'Ticket signature is invalid.',
            'ticket_expired' => 'Ticket has expired.',
            'ticket_not_yet_valid' => 'Ticket is not yet valid.',
            'instance_mismatch' => 'Ticket instance does not match.',
            'username_mismatch' => 'Ticket username does not match.',
            'uuid_mismatch' => 'Ticket UUID does not match.',
            'ip_mismatch' => 'Client IP does not match ticket binding.',
            'invalid_proof' => 'Challenge proof is invalid.',
            'ticket_not_found' => 'Ticket was not found.',
            'ticket_revoked' => 'Ticket has been revoked.',
            'ticket_replayed' => 'Ticket has already been used.',
            default => $reason,
        };
    }
}
