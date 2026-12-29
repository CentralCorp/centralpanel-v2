<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuthGuardEvent;
use App\Models\AuthGuardKey;
use App\Models\AuthGuardManifest;
use App\Models\AuthGuardServerToken;
use App\Models\AuthGuardSetting;
use App\Models\AuthGuardTicket;
use App\Models\Instance;
use App\Services\AuthGuardService;
use App\Support\LauncherCache;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use RuntimeException;

class AdminAuthGuardController extends Controller
{
    public function __construct(
        private readonly AuthGuardService $authGuard
    ) {
    }

    public function index(Request $request)
    {
        $settings = $this->authGuard->settings(true);
        $activeTab = (string) $request->query('tab', 'settings');
        if (!in_array($activeTab, ['settings', 'keys', 'tokens', 'manifests', 'events'], true)) {
            $activeTab = 'settings';
        }

        $instances = Instance::query()->orderBy('position')->orderBy('id')->get();
        $keys = AuthGuardKey::query()->orderByDesc('id')->get();
        $tokens = AuthGuardServerToken::query()->with('creator')->orderByDesc('id')->get();
        $manifests = AuthGuardManifest::query()->orderByDesc('id')->paginate(20, ['*'], 'manifests_page');
        $events = AuthGuardEvent::query()
            ->when($request->filled('event_filter'), fn ($q) => $q->where('event', (string) $request->query('event_filter')))
            ->orderByDesc('id')
            ->paginate(30, ['*'], 'events_page');
        $recentTickets = AuthGuardTicket::query()->orderByDesc('id')->limit(15)->get();

        $baseUrl = rtrim($request->getSchemeAndHttpHost(), '/');
        $endpoints = [
            'jwks' => $baseUrl . '/utils/auth-guard/jwks',
            'ticket' => $baseUrl . '/utils/auth-guard/ticket',
            'verify' => $baseUrl . '/utils/auth-guard/verify',
            'manifests_api' => $baseUrl . '/api/v1/auth-guard/manifests',
        ];

        return view('admin.auth-guard.index', compact(
            'settings',
            'activeTab',
            'instances',
            'keys',
            'tokens',
            'manifests',
            'events',
            'recentTickets',
            'endpoints'
        ));
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'enabled' => 'nullable|boolean',
            'default_mode' => ['required', Rule::in(['strict', 'permissive'])],
            'ticket_ttl_seconds' => 'required|integer|min:15|max:300',
            'min_launcher_version' => 'nullable|string|max:64',
            'enforce_build_manifest' => 'nullable|boolean',
            'bind_ip' => 'nullable|boolean',
            'allow_offline_fallback' => 'nullable|boolean',
            'block_azuriom_microsoft_username_collision' => 'nullable|boolean',
            'event_retention_days' => 'required|integer|min:1|max:3650',
            'github_repo' => 'required|string|max:160',
        ]);

        AuthGuardSetting::setMany([
            'enabled' => $request->boolean('enabled'),
            'default_mode' => $validated['default_mode'],
            'ticket_ttl_seconds' => (int) $validated['ticket_ttl_seconds'],
            'min_launcher_version' => isset($validated['min_launcher_version']) && trim($validated['min_launcher_version']) !== ''
                ? trim($validated['min_launcher_version'])
                : null,
            'enforce_build_manifest' => $request->boolean('enforce_build_manifest'),
            'bind_ip' => $request->boolean('bind_ip'),
            'allow_offline_fallback' => $request->boolean('allow_offline_fallback'),
            'block_azuriom_microsoft_username_collision' => $request->boolean('block_azuriom_microsoft_username_collision'),
            'event_retention_days' => (int) $validated['event_retention_days'],
            'github_repo' => trim($validated['github_repo']),
        ]);

        $this->authGuard->flushSettingsCache();
        if ($request->boolean('enabled')) {
            $this->authGuard->ensureActiveKey();
        }
        LauncherCache::flushMetadata();

        return redirect()
            ->route('admin.auth-guard', ['tab' => 'settings'])
            ->with('success', __('messages.auth_guard.flash_settings_updated'));
    }

    public function updateInstanceMode(Request $request, Instance $instance): RedirectResponse
    {
        $validated = $request->validate([
            'auth_guard_mode' => ['required', Rule::in(['inherit', 'strict', 'permissive', 'off'])],
        ]);

        $instance->update([
            'auth_guard_mode' => $validated['auth_guard_mode'],
        ]);

        LauncherCache::flushMetadata();

        return redirect()
            ->route('admin.auth-guard', ['tab' => 'settings'])
            ->with('success', __('messages.auth_guard.flash_instance_updated', ['name' => $instance->name]));
    }

    public function rotateKey(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'grace_hours' => 'nullable|integer|min:0|max:720',
        ]);

        $graceHours = (int) ($validated['grace_hours'] ?? 24);
        $key = $this->authGuard->rotateKey($graceHours);

        return redirect()
            ->route('admin.auth-guard', ['tab' => 'keys'])
            ->with('success', __('messages.auth_guard.flash_key_rotated', ['kid' => $key->kid]));
    }

    public function revokeKey(AuthGuardKey $key): RedirectResponse
    {
        $this->authGuard->revokeKey($key);

        return redirect()
            ->route('admin.auth-guard', ['tab' => 'keys'])
            ->with('success', __('messages.auth_guard.flash_key_revoked', ['kid' => $key->kid]));
    }

    public function storeToken(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:120',
            'instance_slug' => 'nullable|string|max:100',
        ]);

        $generated = AuthGuardServerToken::generateToken(
            $validated['name'],
            $validated['instance_slug'] ?? null,
            $request->user()?->id
        );

        return redirect()
            ->route('admin.auth-guard', ['tab' => 'tokens'])
            ->with('new_ag_server_token', $generated['plain_text'])
            ->with('new_ag_server_token_name', $generated['token']->name)
            ->with('success', __('messages.auth_guard.flash_token_created', ['name' => $generated['token']->name]));
    }

    public function revokeToken(AuthGuardServerToken $token): RedirectResponse
    {
        $token->forceFill(['revoked_at' => now()])->save();

        return redirect()
            ->route('admin.auth-guard', ['tab' => 'tokens'])
            ->with('success', __('messages.auth_guard.flash_token_revoked', ['name' => $token->name]));
    }

    public function storeManifest(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'version' => 'required|string|max:64',
            'platform' => ['required', Rule::in(AuthGuardManifest::PLATFORMS)],
            'binary_hash' => ['required', 'string', 'regex:/^[0-9a-fA-F]{64}$/'],
            'commit_sha' => 'nullable|string|max:64',
            'source_url' => 'nullable|url|max:1000',
        ]);

        $this->authGuard->syncManifestFromArray([
            'version' => $validated['version'],
            'platform' => $validated['platform'],
            'binary_hash' => strtolower($validated['binary_hash']),
            'commit_sha' => $validated['commit_sha'] ?? null,
            'source_url' => $validated['source_url'] ?? null,
            'is_active' => true,
        ]);

        return redirect()
            ->route('admin.auth-guard', ['tab' => 'manifests'])
            ->with('success', __('messages.auth_guard.flash_manifest_added'));
    }

    public function toggleManifest(AuthGuardManifest $manifest): RedirectResponse
    {
        $manifest->update(['is_active' => !$manifest->is_active]);

        return redirect()
            ->route('admin.auth-guard', ['tab' => 'manifests'])
            ->with('success', __('messages.auth_guard.flash_manifest_toggled'));
    }

    public function destroyManifest(AuthGuardManifest $manifest): RedirectResponse
    {
        $manifest->delete();

        return redirect()
            ->route('admin.auth-guard', ['tab' => 'manifests'])
            ->with('success', __('messages.auth_guard.flash_manifest_deleted'));
    }

    public function syncManifest(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'manifest_url' => 'required|string|max:1000',
        ]);

        try {
            $result = $this->authGuard->syncManifestFromUrl($validated['manifest_url']);
        } catch (RuntimeException $e) {
            return redirect()
                ->route('admin.auth-guard', ['tab' => 'manifests'])
                ->with('error', __('messages.auth_guard.flash_manifest_sync_error', ['error' => $e->getMessage()]));
        }

        return redirect()
            ->route('admin.auth-guard', ['tab' => 'manifests'])
            ->with('success', __('messages.auth_guard.flash_manifest_synced', ['count' => $result['synced']]));
    }

    public function revokeTicket(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'jti' => 'required|string|max:64',
        ]);

        $revoked = $this->authGuard->revokeJti($validated['jti']);

        return redirect()
            ->route('admin.auth-guard', ['tab' => 'events'])
            ->with(
                $revoked ? 'success' : 'warning',
                $revoked
                    ? __('messages.auth_guard.flash_ticket_revoked')
                    : __('messages.auth_guard.flash_ticket_not_found')
            );
    }

    public function pruneEvents(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'days' => 'nullable|integer|min:1|max:3650',
        ]);

        $result = $this->authGuard->pruneExpired(isset($validated['days']) ? (int) $validated['days'] : null);

        return redirect()
            ->route('admin.auth-guard', ['tab' => 'events'])
            ->with('success', __('messages.auth_guard.flash_pruned', [
                'events' => $result['events_deleted'],
                'tickets' => $result['tickets_deleted'],
            ]));
    }
}
