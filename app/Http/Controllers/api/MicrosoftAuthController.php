<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Models\MicrosoftPlayer;
use App\Models\OptionsSecurity;
use App\Support\LauncherResponse;
use App\Support\PanelOptions;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class MicrosoftAuthController extends Controller
{
    public function sync(Request $request): JsonResponse
    {
        $accessToken = trim((string) $request->input('access_token', ''));

        if ($accessToken === '') {
            return response()->json([
                'status' => 'error',
                'reason' => 'invalid_token',
                'message' => 'Invalid Minecraft token',
            ], 401, [], LauncherResponse::JSON_FLAGS);
        }

        try {
            $response = Http::withToken($accessToken)
                ->timeout(10)
                ->get('https://api.minecraftservices.com/minecraft/profile');
        } catch (\Throwable) {
            return response()->json([
                'status' => 'error',
                'reason' => 'invalid_token',
                'message' => 'Invalid Minecraft token',
            ], 401, [], LauncherResponse::JSON_FLAGS);
        }

        $profile = $response->successful() ? $response->json() : null;
        if (!is_array($profile) || empty($profile['id']) || empty($profile['name'])) {
            return response()->json([
                'status' => 'error',
                'reason' => 'invalid_token',
                'message' => 'Invalid Minecraft token',
            ], 401, [], LauncherResponse::JSON_FLAGS);
        }

        $uuid = MicrosoftPlayer::normalizeUuid((string) $profile['id']);
        $username = trim((string) $profile['name']);

        $isSafeHttpUrl = static function (mixed $url): ?string {
            if (!is_string($url)) {
                return null;
            }
            $trimmed = trim($url);
            if ($trimmed === '' || strlen($trimmed) > 512) {
                return null;
            }
            $parts = parse_url($trimmed);
            $scheme = strtolower((string) ($parts['scheme'] ?? ''));

            return in_array($scheme, ['http', 'https'], true) && !empty($parts['host']) ? $trimmed : null;
        };

        $activeSkinUrl = null;
        if (!empty($profile['skins']) && is_array($profile['skins'])) {
            foreach ($profile['skins'] as $skin) {
                if (($skin['state'] ?? '') === 'ACTIVE' && !empty($skin['url'])) {
                    $activeSkinUrl = $isSafeHttpUrl($skin['url']);
                    break;
                }
            }
        }
        if (!$activeSkinUrl) {
            $activeSkinUrl = $isSafeHttpUrl($request->input('skin_url'));
        }

        $activeCapeUrl = null;
        if (!empty($profile['capes']) && is_array($profile['capes'])) {
            foreach ($profile['capes'] as $cape) {
                if (($cape['state'] ?? '') === 'ACTIVE' && !empty($cape['url'])) {
                    $activeCapeUrl = $isSafeHttpUrl($cape['url']);
                    break;
                }
            }
        }
        if (!$activeCapeUrl) {
            $activeCapeUrl = $isSafeHttpUrl($request->input('cape_url'));
        }

        $defaultRole = PanelOptions::ensureRoles();

        $xuidInput = $request->input('xuid');
        $cleanXuid = (is_string($xuidInput) && preg_match('/^[0-9]{1,32}$/', trim($xuidInput)))
            ? trim($xuidInput)
            : null;

        $player = \Illuminate\Support\Facades\DB::transaction(function () use ($uuid, $username, $defaultRole, $cleanXuid, $activeSkinUrl, $activeCapeUrl, $request) {
            $player = MicrosoftPlayer::where('uuid', $uuid)->lockForUpdate()->first();
            if (!$player) {
                // Match pre-registered player by case-insensitive username where uuid was null
                $player = MicrosoftPlayer::whereNull('uuid')
                    ->whereRaw('LOWER(username) = ?', [strtolower($username)])
                    ->lockForUpdate()
                    ->first();
            }

            // Prevent unique username collision if another player previously held this username
            $colliding = MicrosoftPlayer::whereRaw('LOWER(username) = ?', [strtolower($username)])
                ->when($player, fn ($q) => $q->where('id', '!=', $player->id))
                ->lockForUpdate()
                ->first();

            if ($colliding) {
                $suffix = $colliding->uuid ? substr($colliding->uuid, 0, 6) : (string) $colliding->id;
                $colliding->update(['username' => $colliding->username . '_' . $suffix]);
            }

            $isNewPlayer = !$player;
            if (!$player) {
                $player = new MicrosoftPlayer([
                    'uuid' => $uuid,
                    'username' => $username,
                    'role_id' => $defaultRole->id,
                    'money' => 0,
                    'is_banned' => false,
                ]);
            } else {
                $player->uuid = $uuid;
                $player->username = $username;
                if (!$player->role_id) {
                    $player->role_id = $defaultRole->id;
                }
            }

            if ($cleanXuid !== null) {
                $player->xuid = $cleanXuid;
            }
            if ($activeSkinUrl !== null) {
                $player->skin_url = $activeSkinUrl;
            }
            if ($activeCapeUrl !== null || $request->has('cape_url')) {
                $player->cape_url = $activeCapeUrl;
            }

            $recentlySeen = !$isNewPlayer
                && $player->last_seen_at !== null
                && $player->last_seen_at->gt(now()->subMinutes(5));

            if ($isNewPlayer || $player->isDirty() || !$recentlySeen) {
                $player->last_seen_at = now();
                $player->save();
            }

            return $player;
        });

        if ($player->is_banned && $player->banned_until !== null && $player->banned_until->isPast()) {
            $player->forceFill([
                'is_banned' => false,
                'ban_reason' => null,
                'banned_until' => null,
            ])->save();
        }

        if ($player->isCurrentlyBanned()) {
            $payload = [
                'status' => 'error',
                'reason' => 'user_banned',
                'message' => $player->ban_reason ?: 'Account banned',
            ];
            if ($player->banned_until !== null) {
                $payload['banned_until'] = $player->banned_until->toIso8601String();
            }

            return response()->json($payload, 403, [], LauncherResponse::JSON_FLAGS);
        }

        $role = $player->role()->first() ?? $defaultRole;
        $security = OptionsSecurity::first();

        $globalBypassRoles = array_map('strtolower', array_filter($security?->maintenance_bypass_roles ?? []));
        $globalBypassUsers = array_map('strtolower', array_filter($security?->maintenance_bypass_users ?? []));

        $maintenanceBypass = (bool) ($role?->bypass_maintenance)
            || ($role && in_array(strtolower($role->name), $globalBypassRoles, true))
            || in_array(strtolower($player->username), $globalBypassUsers, true)
            || ($player->uuid && in_array(strtolower($player->uuid), $globalBypassUsers, true));

        $domain = $request->getHost();
        $protocol = $request->isSecure() ? 'https' : 'http';
        $port = $request->getPort();
        $baseURL = $protocol . '://' . $domain . (($port && !in_array($port, [80, 443], true)) ? ":$port" : '');

        return response()->json([
            'status' => 'success',
            'uuid' => $player->uuid,
            'username' => $player->username,
            'money' => (int) $player->money,
            'banned' => false,
            'ban_reason' => null,
            'verified' => true,
            'maintenance_bypass' => $maintenanceBypass,
            'role' => [
                'id' => (int) $role->id,
                'name' => $role->name,
                'color' => $role->color ?: '#00bd7a',
                'background' => $role->background_path
                    ? ($baseURL . '/storage/' . ltrim($role->background_path, '/'))
                    : null,
            ],
        ], 200, [], LauncherResponse::JSON_FLAGS);
    }
}
