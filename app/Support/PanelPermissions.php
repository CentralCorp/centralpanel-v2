<?php

namespace App\Support;

use App\Models\PanelAdminRole;
use Illuminate\Support\Facades\Schema;

class PanelPermissions
{
    /**
     * All granular permissions grouped by sidebar category.
     *
     * @return array<string, array<int, string>>
     */
    public static function grouped(): array
    {
        return [
            'panel' => [
                'dashboard.view',
                'users.manage',
                'panel_roles.manage',
                'audit_logs.view',
                'player_logs.view',
                'config.manage',
                'cdn.manage',
                'file_manager.manage',
                'updates.manage',
            ],
            'configuration' => [
                'general.manage',
                'rpc.manage',
                'server.manage',
            ],
            'security' => [
                'security.manage',
                'auth_guard.manage',
                'whitelist.manage',
                'roles.manage',
                'players.manage',
            ],
            'client' => [
                'instances.manage',
                'curseforge.manage',
                'mods.manage',
                'loader.manage',
                'ignore.manage',
            ],
            'interface' => [
                'ui_builder.manage',
                'bg.manage',
                'news.manage',
            ],
        ];
    }

    /**
     * @return array<int, string>
     */
    public static function all(): array
    {
        $flat = [];
        foreach (self::grouped() as $items) {
            foreach ($items as $perm) {
                $flat[] = $perm;
            }
        }

        return $flat;
    }

    /**
     * Ensure built-in Admin role exists and return it.
     */
    public static function ensureDefaults(): ?PanelAdminRole
    {
        if (!Schema::hasTable('panel_admin_roles')) {
            return null;
        }

        $admin = PanelAdminRole::query()->firstOrCreate(
            ['slug' => 'admin'],
            [
                'name' => 'Admin',
                'description' => 'Full access to all panel features',
                'color' => '#dc3545',
                'is_system' => true,
                'permissions' => ['*'],
            ]
        );

        // Protect built-in admin role integrity
        if (!$admin->is_system || !in_array('*', $admin->permissions ?? [], true)) {
            $admin->forceFill([
                'is_system' => true,
                'permissions' => ['*'],
            ])->save();
        }

        return $admin;
    }

    /**
     * Sanitize an incoming list of permission keys against the catalog.
     *
     * @param  array<int, mixed>  $permissions
     * @return array<int, string>
     */
    public static function sanitize(array $permissions): array
    {
        $allowed = array_flip(self::all());
        $clean = [];
        foreach ($permissions as $perm) {
            if (!is_string($perm)) {
                continue;
            }
            $perm = trim($perm);
            if ($perm === '*' || isset($allowed[$perm])) {
                $clean[$perm] = true;
            }
        }

        return array_keys($clean);
    }
}
