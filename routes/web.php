<?php

use App\Http\Controllers\Admin\AdminAuditLogController;
use App\Http\Controllers\Admin\AdminPanelRoleController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\ProfileController;
use App\Http\Controllers\Admin\SettingsExportController;
use App\Http\Controllers\Admin\UpdateController;
use App\Http\Controllers\AdminBgController;
use App\Http\Controllers\AdminConfigController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\AdminIgnoreController;
use App\Http\Controllers\AdminInstanceController;
use App\Http\Controllers\AdminLoaderController;
use App\Http\Controllers\AdminModController;
use App\Http\Controllers\AdminNewsController;
use App\Http\Controllers\AdminPlayerController;
use App\Http\Controllers\AdminRoleController;
use App\Http\Controllers\AdminRpcController;
use App\Http\Controllers\AdminSecurityController;
use App\Http\Controllers\AdminServerController;
use App\Http\Controllers\AdminUIController;
use App\Http\Controllers\AdminWhitelistController;
use App\Http\Controllers\api\ApiController;
use App\Http\Controllers\api\FileController;
use App\Http\Controllers\api\MicrosoftAuthController;
use App\Http\Controllers\api\ModController;
use App\Http\Controllers\api\NewsController;
use App\Http\Controllers\Auth\TwoFactorController;
use App\Http\Controllers\InstallController;
use App\Http\Controllers\PanelController;
use App\Http\Controllers\users\AdminUserController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Auth::routes(['register' => false]);

Route::get('/', [PanelController::class, 'root']);

Route::get('/install', [InstallController::class, 'showDatabase'])->name('install.database');
Route::post('/install', [InstallController::class, 'install'])->name('install.store');
Route::get('/install/finish', [InstallController::class, 'finish'])->name('install.finish');

// Two-factor authentication challenge routes (authenticated users with 2FA enabled)
Route::middleware('auth')->group(function () {
    Route::get('/2fa/challenge', [TwoFactorController::class, 'show'])->name('two-factor.challenge');
    Route::post('/2fa/challenge', [TwoFactorController::class, 'verify'])->middleware('throttle:10,1')->name('two-factor.verify');
});

Route::prefix('admin')->middleware(['auth', '2fa', 'audit.admin'])->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->middleware('perm:dashboard.view')->name('admin.index');

    // User self-service Profile & 2FA setup (accessible to every authenticated panel user)
    Route::get('/profile', [ProfileController::class, 'show'])->name('admin.profile');
    Route::put('/profile', [ProfileController::class, 'update'])->name('admin.profile.update');
    Route::post('/profile/2fa/enable', [ProfileController::class, 'enableTwoFactor'])->middleware('throttle:10,1')->name('admin.profile.2fa.enable');
    Route::post('/profile/2fa/recovery', [ProfileController::class, 'regenerateRecoveryCodes'])->middleware('throttle:10,1')->name('admin.profile.2fa.recovery');
    Route::post('/profile/2fa/disable', [ProfileController::class, 'disableTwoFactor'])->middleware('throttle:10,1')->name('admin.profile.2fa.disable');

    // Panel RBAC Roles
    Route::middleware('perm:panel_roles.manage')->group(function () {
        Route::get('/panel-roles', [AdminPanelRoleController::class, 'index'])->name('admin.panel-roles');
        Route::post('/panel-roles', [AdminPanelRoleController::class, 'store'])->name('admin.panel-roles.store');
        Route::put('/panel-roles/{role}', [AdminPanelRoleController::class, 'update'])->name('admin.panel-roles.update');
        Route::delete('/panel-roles/{role}', [AdminPanelRoleController::class, 'destroy'])->name('admin.panel-roles.destroy');
    });

    // Audit Logs
    Route::middleware('perm:audit_logs.view')->group(function () {
        Route::get('/audit-logs', [AdminAuditLogController::class, 'index'])->name('admin.audit-logs');
        Route::get('/audit-logs/export', [AdminAuditLogController::class, 'export'])->name('admin.audit-logs.export');
        Route::post('/audit-logs/prune', [AdminAuditLogController::class, 'prune'])->middleware('perm:users.manage')->name('admin.audit-logs.prune');
        Route::post('/audit-logs/retention', [AdminAuditLogController::class, 'updateRetention'])->middleware('perm:users.manage')->name('admin.audit-logs.retention');
    });

    // Player Crash / Support Logs (anonymized)
    Route::middleware('perm:player_logs.view')->prefix('player-logs')->name('admin.player-logs')->group(function () {
        Route::get('/', [\App\Http\Controllers\Admin\AdminPlayerLogController::class, 'index']);
        Route::post('/prune', [\App\Http\Controllers\Admin\AdminPlayerLogController::class, 'prune'])->middleware('perm:users.manage')->name('.prune');
        Route::get('/{log}', [\App\Http\Controllers\Admin\AdminPlayerLogController::class, 'show'])->name('.show')->whereNumber('log');
        Route::get('/{log}/download', [\App\Http\Controllers\Admin\AdminPlayerLogController::class, 'download'])->name('.download')->whereNumber('log');
        Route::delete('/{log}', [\App\Http\Controllers\Admin\AdminPlayerLogController::class, 'destroy'])->middleware('perm:users.manage')->name('.destroy')->whereNumber('log');
    });

    // Cloudflare R2 CDN
    Route::middleware('perm:cdn.manage')->prefix('cdn')->name('admin.cdn')->group(function () {
        Route::get('/', [\App\Http\Controllers\Admin\AdminCdnController::class, 'index']);
        Route::post('/', [\App\Http\Controllers\Admin\AdminCdnController::class, 'update'])->name('.update');
        Route::post('/test', [\App\Http\Controllers\Admin\AdminCdnController::class, 'test'])->name('.test');
        Route::post('/instances/{instance}/prepare', [\App\Http\Controllers\Admin\AdminCdnController::class, 'prepare'])->name('.prepare');
        Route::post('/instances/{instance}/upload-batch', [\App\Http\Controllers\Admin\AdminCdnController::class, 'uploadBatch'])->name('.upload-batch');
        Route::post('/instances/{instance}/prune', [\App\Http\Controllers\Admin\AdminCdnController::class, 'prune'])->name('.prune');
    });

    // Config & Export/Import
    Route::middleware('perm:config.manage')->group(function () {
        Route::get('/config', [AdminConfigController::class, 'show'])->name('admin.config');
        Route::post('/config', [AdminConfigController::class, 'update'])->name('admin.config.update');
        Route::get('/settings/export', [SettingsExportController::class, 'export'])->name('admin.settings.export');
        Route::post('/settings/import', [SettingsExportController::class, 'import'])->name('admin.settings.import');
    });

    // Instances
    Route::middleware('perm:instances.manage')->group(function () {
        Route::get('/instances', [AdminInstanceController::class, 'index'])->name('admin.instances');
        Route::get('/instances/create', [AdminInstanceController::class, 'create'])->name('admin.instances.create');
        Route::post('/instances', [AdminInstanceController::class, 'store'])->name('admin.instances.store');
        Route::post('/instances/switch', [AdminInstanceController::class, 'switchInstance'])->name('admin.instances.switch');
        Route::get('/instances/maintenance', [AdminSecurityController::class, 'instanceMaintenance'])->name('admin.instances.maintenance');
        Route::post('/instances/maintenance', [AdminSecurityController::class, 'update'])->name('admin.instances.maintenance.update');
        Route::post('/instances/{instance}/default', [AdminInstanceController::class, 'setDefault'])->name('admin.instances.default');
        Route::get('/instances/{instance}/edit', [AdminInstanceController::class, 'edit'])->name('admin.instances.edit');
        Route::put('/instances/{instance}', [AdminInstanceController::class, 'update'])->name('admin.instances.update');
        Route::delete('/instances/{instance}', [AdminInstanceController::class, 'destroy'])->name('admin.instances.destroy');
    });

    // Launcher / Player Roles
    Route::middleware('perm:roles.manage')->group(function () {
        Route::get('/roles', [AdminRoleController::class, 'index'])->name('admin.roles');
        Route::post('/roles', [AdminRoleController::class, 'store'])->name('admin.roles.store');
        Route::put('/roles/{role}', [AdminRoleController::class, 'update'])->name('admin.roles.update');
        Route::delete('/roles/{role}', [AdminRoleController::class, 'destroy'])->name('admin.roles.destroy');
    });

    // Microsoft / External Players
    Route::middleware('perm:players.manage')->group(function () {
        Route::get('/players', [AdminPlayerController::class, 'index'])->name('admin.players');
        Route::post('/players', [AdminPlayerController::class, 'store'])->name('admin.players.store');
        Route::post('/players/api/toggle', [AdminPlayerController::class, 'toggleApi'])->name('admin.players.api.toggle');
        Route::post('/players/api/tokens', [AdminPlayerController::class, 'storeToken'])->name('admin.players.api.tokens.store');
        Route::delete('/players/api/tokens/{token}', [AdminPlayerController::class, 'destroyToken'])->name('admin.players.api.tokens.destroy');
        Route::put('/players/{player}', [AdminPlayerController::class, 'update'])->name('admin.players.update');
        Route::post('/players/{player}/ban', [AdminPlayerController::class, 'toggleBan'])->name('admin.players.toggleBan');
        Route::delete('/players/{player}', [AdminPlayerController::class, 'destroy'])->name('admin.players.destroy');
    });

    // News
    Route::middleware('perm:news.manage')->group(function () {
        Route::get('/news', [AdminNewsController::class, 'index'])->name('admin.news');
        Route::get('/news/create', [AdminNewsController::class, 'create'])->name('admin.news.create');
        Route::post('/news', [AdminNewsController::class, 'store'])->name('admin.news.store');
        Route::get('/news/{news}/edit', [AdminNewsController::class, 'edit'])->name('admin.news.edit');
        Route::put('/news/{news}', [AdminNewsController::class, 'update'])->name('admin.news.update');
        Route::delete('/news/{news}', [AdminNewsController::class, 'destroy'])->name('admin.news.destroy');
    });

    // General
    Route::middleware('perm:general.manage')->group(function () {
        Route::get('/general', [AdminController::class, 'general'])->name('admin.general');
        Route::post('/general/update', [AdminController::class, 'updateGeneral'])->name('admin.general.update');
    });

    // Security
    Route::middleware('perm:security.manage')->group(function () {
        Route::get('/security', [AdminSecurityController::class, 'show'])->name('admin.security');
        Route::post('/security/update', [AdminSecurityController::class, 'update'])->name('admin.security.update');
    });

    // Auth-Guard (cc-ag-v1)
    Route::middleware('perm:auth_guard.manage')->prefix('auth-guard')->name('admin.auth-guard')->group(function () {
        Route::get('/', [\App\Http\Controllers\Admin\AdminAuthGuardController::class, 'index']);
        Route::post('/settings', [\App\Http\Controllers\Admin\AdminAuthGuardController::class, 'updateSettings'])->name('.settings');
        Route::post('/instances/{instance}/mode', [\App\Http\Controllers\Admin\AdminAuthGuardController::class, 'updateInstanceMode'])->name('.instance-mode');
        Route::post('/keys/rotate', [\App\Http\Controllers\Admin\AdminAuthGuardController::class, 'rotateKey'])->name('.keys.rotate');
        Route::post('/keys/{key}/revoke', [\App\Http\Controllers\Admin\AdminAuthGuardController::class, 'revokeKey'])->name('.keys.revoke');
        Route::post('/tokens', [\App\Http\Controllers\Admin\AdminAuthGuardController::class, 'storeToken'])->name('.tokens.store');
        Route::post('/tokens/{token}/revoke', [\App\Http\Controllers\Admin\AdminAuthGuardController::class, 'revokeToken'])->name('.tokens.revoke');
        Route::post('/manifests', [\App\Http\Controllers\Admin\AdminAuthGuardController::class, 'storeManifest'])->name('.manifests.store');
        Route::post('/manifests/sync', [\App\Http\Controllers\Admin\AdminAuthGuardController::class, 'syncManifest'])->name('.manifests.sync');
        Route::post('/manifests/{manifest}/toggle', [\App\Http\Controllers\Admin\AdminAuthGuardController::class, 'toggleManifest'])->name('.manifests.toggle');
        Route::delete('/manifests/{manifest}', [\App\Http\Controllers\Admin\AdminAuthGuardController::class, 'destroyManifest'])->name('.manifests.destroy');
        Route::post('/tickets/revoke', [\App\Http\Controllers\Admin\AdminAuthGuardController::class, 'revokeTicket'])->name('.tickets.revoke');
        Route::post('/events/prune', [\App\Http\Controllers\Admin\AdminAuthGuardController::class, 'pruneEvents'])->name('.events.prune');
    });

    // Servers
    Route::middleware('perm:server.manage')->group(function () {
        Route::get('/server', [AdminServerController::class, 'show'])->name('admin.server');
        Route::post('/server/store', [AdminServerController::class, 'store'])->name('admin.server.store');
        Route::post('/server/update', [AdminServerController::class, 'update'])->name('admin.server.update');
        Route::put('/server/{id}', [AdminServerController::class, 'updateServer'])->name('admin.server.updateServer')->whereNumber('id');
        Route::delete('/server/{id}', [AdminServerController::class, 'destroy'])->name('admin.server.destroy')->whereNumber('id');
        Route::post('/server/set-default', [AdminServerController::class, 'setDefaultServer'])->name('admin.server.set-default');
        Route::post('/server/sync', [AdminServerController::class, 'sync'])->name('admin.server.sync');
        Route::post('/server/{serverId}/icon', [AdminServerController::class, 'updateIcon'])->name('admin.server.updateIcon');
        Route::delete('/server/{serverId}/icon', [AdminServerController::class, 'deleteIcon'])->name('admin.server.deleteIcon');
    });

    // UI & UI Studio
    Route::middleware('perm:ui_builder.manage')->group(function () {
        Route::get('/ui', [AdminUIController::class, 'show'])->name('admin.ui');
        Route::post('/ui/update', [AdminUIController::class, 'update'])->name('admin.ui.update');
        Route::get('/ui-builder', [App\Http\Controllers\AdminUiBuilderController::class, 'index'])->name('admin.ui-builder');
        Route::post('/ui-builder/save', [App\Http\Controllers\AdminUiBuilderController::class, 'save'])->name('admin.ui-builder.save');
        Route::post('/ui-builder/reset', [App\Http\Controllers\AdminUiBuilderController::class, 'reset'])->name('admin.ui-builder.reset');
        Route::get('/ui-builder/export', [App\Http\Controllers\AdminUiBuilderController::class, 'export'])->name('admin.ui-builder.export');
        Route::post('/ui-builder/import', [App\Http\Controllers\AdminUiBuilderController::class, 'import'])->name('admin.ui-builder.import');
    });

    // Whitelist
    Route::middleware('perm:whitelist.manage')->group(function () {
        Route::get('/whitelist', [AdminWhitelistController::class, 'index'])->name('admin.whitelist');
        Route::post('/whitelist', [AdminWhitelistController::class, 'store'])->name('admin.whitelist.store');
        Route::get('/whitelist/fetch-users', [AdminWhitelistController::class, 'fetchUsers'])->name('admin.whitelist.fetchUsers');
        Route::get('/whitelist/fetch-roles', [AdminWhitelistController::class, 'fetchRoles'])->name('admin.whitelist.fetchRoles');
        Route::delete('/whitelist/user/{id}', [AdminWhitelistController::class, 'destroyUser'])->name('admin.whitelist.destroyUser');
        Route::delete('/whitelist/role/{id}', [AdminWhitelistController::class, 'destroyRole'])->name('admin.whitelist.destroyRole');
    });

    // Ignored Folders
    Route::middleware('perm:ignore.manage')->group(function () {
        Route::get('/ignore', [AdminIgnoreController::class, 'index'])->name('admin.ignore');
        Route::get('/ignore/browse', [AdminIgnoreController::class, 'browse'])->name('admin.ignore.browse');
        Route::post('/ignore', [AdminIgnoreController::class, 'store'])->name('admin.ignore.store');
        Route::delete('/ignore/folder/{id}', [AdminIgnoreController::class, 'destroyFolder'])->name('admin.ignore.destroyFolder');
    });

    // Optional Mods
    Route::middleware('perm:mods.manage')->group(function () {
        Route::get('/mods', [AdminModController::class, 'index'])->name('admin.mods');
        Route::post('/mods/add', [AdminModController::class, 'addOptionalMod'])->name('admin.mods.addOptional');
        Route::post('/mods/update', [AdminModController::class, 'updateOptionalMod'])->name('admin.mods.updateOptional');
        Route::post('/mods/delete/{id}', [AdminModController::class, 'deleteOptionalMod'])->name('admin.mods.delete');
        Route::get('/mods/{id}', [AdminModController::class, 'getOptionalModDetails'])->name('admin.mods.getOptionalModDetails');
    });

    // Loader
    Route::middleware('perm:loader.manage')->group(function () {
        Route::get('/loader', [AdminLoaderController::class, 'index'])->name('admin.loader');
        Route::post('/loader/update', [AdminLoaderController::class, 'update'])->name('admin.loader.update');
        Route::get('/loader/builds', [AdminLoaderController::class, 'getForgeBuilds'])->name('admin.loader.builds');
        Route::get('/loader/fabric-versions', [AdminLoaderController::class, 'getFabricVersions'])->name('admin.loader.fabric-versions');
        Route::get('/loader/neoforge-versions', [AdminLoaderController::class, 'getNeoForgeVersions'])->name('admin.loader.neoforge-versions');
        Route::get('/loader/quilt-versions', [AdminLoaderController::class, 'getQuiltVersions'])->name('admin.loader.quilt-versions');
        Route::get('/loader/legacyfabric-versions', [AdminLoaderController::class, 'getLegacyFabricVersions'])->name('admin.loader.legacyfabric-versions');
    });

    // Discord RPC
    Route::middleware('perm:rpc.manage')->group(function () {
        Route::get('/rpc', [AdminRpcController::class, 'show'])->name('admin.rpc');
        Route::post('/rpc/update', [AdminRpcController::class, 'update'])->name('admin.rpc.update');
    });

    // Panel Users
    Route::middleware('perm:users.manage')->group(function () {
        Route::get('/users', [AdminUserController::class, 'index'])->name('admin.users');
        Route::get('/users/create', [AdminUserController::class, 'create'])->name('admin.users.create');
        Route::post('/users/add', [AdminUserController::class, 'add'])->name('admin.users.add');
        Route::delete('/users/delete/{id}', [AdminUserController::class, 'delete'])->name('admin.users.delete');
        Route::get('/users/edit/{id}', [AdminUserController::class, 'edit'])->name('admin.users.edit');
        Route::put('/users/update/{id}', [AdminUserController::class, 'update'])->name('admin.users.update');
        Route::post('/users/{id}/reset-2fa', [AdminUserController::class, 'resetTwoFactor'])->name('admin.users.reset-2fa');
    });

    // Backgrounds
    Route::middleware('perm:bg.manage')->group(function () {
        Route::get('/bg', [AdminBgController::class, 'index'])->name('admin.bg');
        Route::post('/bg/update', [AdminBgController::class, 'update'])->name('admin.bg.update');
        Route::delete('/bg/destroy/{role_id}', [AdminBgController::class, 'destroy'])->name('admin.bg.destroy');
    });

    // Updates & Cache
    Route::middleware('perm:updates.manage')->group(function () {
        Route::get('/update', [UpdateController::class, 'index'])->name('admin.update');
        Route::post('/update', [UpdateController::class, 'update'])->name('admin.update.run');
        Route::post('/update/cache', [UpdateController::class, 'clearCache'])->name('admin.update.cache');
    });
});

Route::get('/file-manager', [PanelController::class, 'fileManager'])
    ->name('admin.file-manager')
    ->middleware(['auth', '2fa', 'perm:file_manager.manage']);

Route::prefix('utils')->group(function () {
    Route::get('/api', [ApiController::class, 'getOptions']);
    Route::get('/mods', [ModController::class, 'getMods']);
    Route::get('/news', [NewsController::class, 'getNews']);
    Route::get('/instances', [ApiController::class, 'getInstances']);
    Route::get('/instances/{slug}', [ApiController::class, 'getInstance']);
    Route::get('/instances/{slug}/files', [FileController::class, 'getInstanceFiles']);
    Route::get('/instances/{slug}/mods', [ModController::class, 'getInstanceMods']);
    Route::get('/packages/{scope}/{filename}', [FileController::class, 'downloadPackage'])
        ->where([
            'scope' => '[a-zA-Z0-9_-]+',
            'filename' => 'pkg-[a-zA-Z0-9_-]+\.zip',
        ]);
    Route::post('/auth/microsoft/sync', [MicrosoftAuthController::class, 'sync'])->middleware('throttle:30,1');
    Route::prefix('auth-guard')->group(function () {
        Route::get('/jwks', [\App\Http\Controllers\api\AuthGuardApiController::class, 'jwks']);
        Route::post('/ticket', [\App\Http\Controllers\api\AuthGuardApiController::class, 'issueTicket'])->middleware('throttle:60,1');
        Route::post('/verify', [\App\Http\Controllers\api\AuthGuardApiController::class, 'verifyTicket'])->middleware('throttle:300,1');
    });
    Route::post('/logs', [\App\Http\Controllers\api\PlayerLogController::class, 'store'])->middleware('throttle:10,1');
});

Route::get('/data', [FileController::class, 'getFiles']);
Route::get('lang/{locale}', [App\Http\Controllers\LanguageController::class, 'switch'])->name('lang.switch');

require __DIR__ . '/curseforge.php';
