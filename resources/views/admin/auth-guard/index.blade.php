@extends('layouts.admin')

@section('title', __('messages.auth_guard.title'))
@section('page-title', __('messages.auth_guard.title'))

@section('content')
<div class="alert alert-info small py-2 mb-3 d-flex align-items-center justify-content-between flex-wrap gap-2">
    <div class="d-flex align-items-center gap-2">
        <i class="bi bi-shield-check"></i>
        <span>{{ __('messages.auth_guard.intro') }}</span>
    </div>
    <span class="badge {{ $settings['enabled'] ? 'text-bg-success' : 'text-bg-secondary' }}">
        {{ $settings['enabled'] ? __('messages.auth_guard.status_enabled') : __('messages.auth_guard.status_disabled') }}
    </span>
</div>

<ul class="nav nav-tabs mb-3">
    @foreach([
        'settings' => ['icon' => 'bi-sliders', 'label' => __('messages.auth_guard.tab_settings')],
        'keys' => ['icon' => 'bi-key', 'label' => __('messages.auth_guard.tab_keys')],
        'tokens' => ['icon' => 'bi-hdd-stack', 'label' => __('messages.auth_guard.tab_tokens')],
        'manifests' => ['icon' => 'bi-patch-check', 'label' => __('messages.auth_guard.tab_manifests')],
        'events' => ['icon' => 'bi-activity', 'label' => __('messages.auth_guard.tab_events')],
    ] as $tabKey => $tabMeta)
        <li class="nav-item">
            <a class="nav-link {{ $activeTab === $tabKey ? 'active' : '' }}"
               href="{{ route('admin.auth-guard', ['tab' => $tabKey]) }}">
                <i class="bi {{ $tabMeta['icon'] }} me-1"></i>{{ $tabMeta['label'] }}
            </a>
        </li>
    @endforeach
</ul>

@if($activeTab === 'settings')
    <div class="row g-3">
        <div class="col-lg-7">
            <div class="card shadow-sm">
                <div class="card-header">
                    <h2 class="h6 mb-0"><i class="bi bi-sliders me-2"></i>{{ __('messages.auth_guard.global_settings') }}</h2>
                </div>
                <div class="card-body">
                    <form action="{{ route('admin.auth-guard.settings') }}" method="POST">
                        @csrf
                        <div class="panel-muted-surface p-3 mb-3">
                            <div class="form-check form-switch">
                                <input type="hidden" name="enabled" value="0">
                                <input class="form-check-input" type="checkbox" id="ag_enabled" name="enabled" value="1"
                                       {{ old('enabled', $settings['enabled']) ? 'checked' : '' }}>
                                <label class="form-check-label fw-semibold" for="ag_enabled">
                                    {{ __('messages.auth_guard.enable_label') }}
                                </label>
                                <div class="form-text">{{ __('messages.auth_guard.enable_hint') }}</div>
                            </div>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label" for="ag_default_mode">{{ __('messages.auth_guard.default_mode') }}</label>
                                <select class="form-select" id="ag_default_mode" name="default_mode">
                                    <option value="strict" {{ old('default_mode', $settings['default_mode']) === 'strict' ? 'selected' : '' }}>
                                        {{ __('messages.auth_guard.mode_strict') }}
                                    </option>
                                    <option value="permissive" {{ old('default_mode', $settings['default_mode']) === 'permissive' ? 'selected' : '' }}>
                                        {{ __('messages.auth_guard.mode_permissive') }}
                                    </option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="ag_ttl">{{ __('messages.auth_guard.ticket_ttl') }}</label>
                                <input type="number" class="form-control" id="ag_ttl" name="ticket_ttl_seconds"
                                       min="15" max="300" value="{{ old('ticket_ttl_seconds', $settings['ticket_ttl_seconds']) }}" required>
                            </div>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label" for="ag_min_ver">{{ __('messages.auth_guard.min_launcher_version') }}</label>
                                <input type="text" class="form-control" id="ag_min_ver" name="min_launcher_version"
                                       placeholder="2.5.0" value="{{ old('min_launcher_version', $settings['min_launcher_version']) }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="ag_retention">{{ __('messages.auth_guard.event_retention_days') }}</label>
                                <input type="number" class="form-control" id="ag_retention" name="event_retention_days"
                                       min="1" max="3650" value="{{ old('event_retention_days', $settings['event_retention_days']) }}" required>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="ag_github_repo">{{ __('messages.auth_guard.github_repo') }}</label>
                            <input type="text" class="form-control" id="ag_github_repo" name="github_repo"
                                   value="{{ old('github_repo', $settings['github_repo']) }}" required>
                        </div>

                        <div class="form-check form-switch mb-2">
                            <input type="hidden" name="enforce_build_manifest" value="0">
                            <input class="form-check-input" type="checkbox" id="ag_enforce_manifest" name="enforce_build_manifest" value="1"
                                   {{ old('enforce_build_manifest', $settings['enforce_build_manifest']) ? 'checked' : '' }}>
                            <label class="form-check-label" for="ag_enforce_manifest">{{ __('messages.auth_guard.enforce_build_manifest') }}</label>
                        </div>

                        <div class="form-check form-switch mb-2">
                            <input type="hidden" name="bind_ip" value="0">
                            <input class="form-check-input" type="checkbox" id="ag_bind_ip" name="bind_ip" value="1"
                                   {{ old('bind_ip', $settings['bind_ip']) ? 'checked' : '' }}>
                            <label class="form-check-label" for="ag_bind_ip">{{ __('messages.auth_guard.bind_ip') }}</label>
                        </div>

                        <div class="form-check form-switch mb-2">
                            <input type="hidden" name="allow_offline_fallback" value="0">
                            <input class="form-check-input" type="checkbox" id="ag_offline" name="allow_offline_fallback" value="1"
                                   {{ old('allow_offline_fallback', $settings['allow_offline_fallback']) ? 'checked' : '' }}>
                            <label class="form-check-label" for="ag_offline">{{ __('messages.auth_guard.allow_offline_fallback') }}</label>
                        </div>

                        <div class="form-check form-switch mb-4">
                            <input type="hidden" name="block_azuriom_microsoft_username_collision" value="0">
                            <input class="form-check-input" type="checkbox" id="ag_block_az_ms_collision" name="block_azuriom_microsoft_username_collision" value="1"
                                   {{ old('block_azuriom_microsoft_username_collision', $settings['block_azuriom_microsoft_username_collision']) ? 'checked' : '' }}>
                            <label class="form-check-label" for="ag_block_az_ms_collision">{{ __('messages.auth_guard.block_azuriom_microsoft_username_collision') }}</label>
                            <div class="form-text">{{ __('messages.auth_guard.block_azuriom_microsoft_username_collision_hint') }}</div>
                        </div>

                        <button type="submit" class="btn btn-primary btn-icon">
                            <i class="bi bi-save"></i>{{ __('messages.common.update') }}
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card shadow-sm mb-3">
                <div class="card-header">
                    <h2 class="h6 mb-0"><i class="bi bi-link-45deg me-2"></i>{{ __('messages.auth_guard.endpoints_title') }}</h2>
                </div>
                <div class="card-body small">
                    @foreach($endpoints as $key => $url)
                        <div class="mb-2">
                            <div class="fw-semibold text-body-secondary text-uppercase">{{ $key }}</div>
                            <code class="user-select-all text-break">{{ $url }}</code>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="card shadow-sm">
                <div class="card-header">
                    <h2 class="h6 mb-0"><i class="bi bi-layers me-2"></i>{{ __('messages.auth_guard.instances_title') }}</h2>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead>
                        <tr>
                            <th>{{ __('messages.auth_guard.col_instance') }}</th>
                            <th>{{ __('messages.auth_guard.col_mode') }}</th>
                        </tr>
                        </thead>
                        <tbody>
                        @forelse($instances as $inst)
                            <tr>
                                <td>
                                    <div class="fw-semibold">{{ $inst->name }}</div>
                                    <code class="small">{{ $inst->slug }}</code>
                                </td>
                                <td>
                                    <form action="{{ route('admin.auth-guard.instance-mode', $inst) }}" method="POST" class="d-flex gap-2">
                                        @csrf
                                        <select name="auth_guard_mode" class="form-select form-select-sm">
                                            @foreach(['inherit', 'strict', 'permissive', 'off'] as $modeOption)
                                                <option value="{{ $modeOption }}" {{ ($inst->auth_guard_mode ?? 'inherit') === $modeOption ? 'selected' : '' }}>
                                                    {{ __('messages.auth_guard.mode_' . $modeOption) }}
                                                </option>
                                            @endforeach
                                        </select>
                                        <button type="submit" class="btn btn-sm btn-outline-primary">{{ __('messages.auth_guard.save_short') }}</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="2" class="text-body-secondary small p-3">{{ __('messages.auth_guard.empty_instances') }}</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endif

@if($activeTab === 'keys')
    <div class="card shadow-sm">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h2 class="h6 mb-0"><i class="bi bi-key me-2"></i>{{ __('messages.auth_guard.keys_title') }}</h2>
            <form action="{{ route('admin.auth-guard.keys.rotate') }}" method="POST" class="d-flex align-items-center gap-2">
                @csrf
                <label class="small text-body-secondary mb-0" for="grace_hours">{{ __('messages.auth_guard.grace_hours') }}</label>
                <input type="number" id="grace_hours" name="grace_hours" value="24" min="0" max="720" class="form-control form-control-sm" style="width: 85px;">
                <button type="submit" class="btn btn-sm btn-warning btn-icon">
                    <i class="bi bi-arrow-repeat"></i>{{ __('messages.auth_guard.rotate_key') }}
                </button>
            </form>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                <tr>
                    <th>{{ __('messages.auth_guard.col_kid') }}</th>
                    <th>{{ __('messages.auth_guard.col_status') }}</th>
                    <th>{{ __('messages.auth_guard.col_public_key') }}</th>
                    <th>{{ __('messages.auth_guard.col_activated') }}</th>
                    <th>{{ __('messages.auth_guard.col_grace_until') }}</th>
                    <th class="text-end">{{ __('messages.auth_guard.col_actions') }}</th>
                </tr>
                </thead>
                <tbody>
                @forelse($keys as $key)
                    <tr>
                        <td><code>{{ $key->kid }}</code></td>
                        <td>
                            <span class="badge {{ $key->status === 'active' ? 'text-bg-success' : ($key->status === 'grace' ? 'text-bg-warning' : 'text-bg-danger') }}">
                                {{ __('messages.auth_guard.key_status_' . $key->status) }}
                            </span>
                        </td>
                        <td><code class="small user-select-all text-break">{{ $key->public_key }}</code></td>
                        <td class="small">{{ $key->activated_at?->format('Y-m-d H:i') }}</td>
                        <td class="small">{{ $key->grace_until?->format('Y-m-d H:i') ?? '—' }}</td>
                        <td class="text-end">
                            @if($key->status !== 'revoked')
                                <form action="{{ route('admin.auth-guard.keys.revoke', $key) }}" method="POST" class="d-inline">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-outline-danger">{{ __('messages.auth_guard.revoke') }}</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-body-secondary py-4">{{ __('messages.auth_guard.empty_keys') }}</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endif

@if($activeTab === 'tokens')
    @if(session('new_ag_server_token'))
        <div class="alert alert-warning shadow-sm">
            <div class="fw-semibold mb-1">
                <i class="bi bi-exclamation-triangle me-1"></i>{{ __('messages.auth_guard.new_token_warning') }}
            </div>
            <div class="small mb-2">{{ session('new_ag_server_token_name') }}</div>
            <input type="text" class="form-control font-monospace" value="{{ session('new_ag_server_token') }}" readonly onclick="this.select()">
        </div>
    @endif

    <div class="card shadow-sm mb-3">
        <div class="card-header">
            <h2 class="h6 mb-0"><i class="bi bi-plus-circle me-2"></i>{{ __('messages.auth_guard.create_token') }}</h2>
        </div>
        <div class="card-body">
            <form action="{{ route('admin.auth-guard.tokens.store') }}" method="POST" class="row g-2 align-items-end">
                @csrf
                <div class="col-md-5">
                    <label class="form-label" for="token_name">{{ __('messages.auth_guard.token_name') }}</label>
                    <input type="text" id="token_name" name="name" class="form-control" required maxlength="120">
                </div>
                <div class="col-md-5">
                    <label class="form-label" for="token_instance">{{ __('messages.auth_guard.token_scope') }}</label>
                    <select id="token_instance" name="instance_slug" class="form-select">
                        <option value="">{{ __('messages.auth_guard.scope_all_instances') }}</option>
                        @foreach($instances as $inst)
                            <option value="{{ $inst->slug }}">{{ $inst->name }} ({{ $inst->slug }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100">{{ __('messages.auth_guard.generate') }}</button>
                </div>
            </form>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                <tr>
                    <th>{{ __('messages.auth_guard.token_name') }}</th>
                    <th>{{ __('messages.auth_guard.token_prefix') }}</th>
                    <th>{{ __('messages.auth_guard.token_scope') }}</th>
                    <th>{{ __('messages.auth_guard.col_status') }}</th>
                    <th>{{ __('messages.auth_guard.col_last_used') }}</th>
                    <th class="text-end">{{ __('messages.auth_guard.col_actions') }}</th>
                </tr>
                </thead>
                <tbody>
                @forelse($tokens as $token)
                    <tr>
                        <td class="fw-semibold">{{ $token->name }}</td>
                        <td><code>{{ $token->token_prefix }}…</code></td>
                        <td><code>{{ $token->instance_slug ?: '*' }}</code></td>
                        <td>
                            <span class="badge {{ $token->revoked_at ? 'text-bg-danger' : 'text-bg-success' }}">
                                {{ $token->revoked_at ? __('messages.auth_guard.token_revoked') : __('messages.auth_guard.token_active') }}
                            </span>
                        </td>
                        <td class="small">{{ $token->last_used_at?->format('Y-m-d H:i') ?? '—' }}</td>
                        <td class="text-end">
                            @if(!$token->revoked_at)
                                <form action="{{ route('admin.auth-guard.tokens.revoke', $token) }}" method="POST" class="d-inline">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-outline-danger">{{ __('messages.auth_guard.revoke') }}</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-body-secondary py-4">{{ __('messages.auth_guard.empty_tokens') }}</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endif

@if($activeTab === 'manifests')
    <div class="row g-3 mb-3">
        <div class="col-lg-7">
            <div class="card shadow-sm h-100">
                <div class="card-header">
                    <h2 class="h6 mb-0"><i class="bi bi-plus-circle me-2"></i>{{ __('messages.auth_guard.add_manifest') }}</h2>
                </div>
                <div class="card-body">
                    <form action="{{ route('admin.auth-guard.manifests.store') }}" method="POST" class="row g-2">
                        @csrf
                        <div class="col-md-4">
                            <label class="form-label">{{ __('messages.auth_guard.col_version') }}</label>
                            <input type="text" name="version" class="form-control form-control-sm" placeholder="2.5.0" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">{{ __('messages.auth_guard.col_platform') }}</label>
                            <select name="platform" class="form-select form-select-sm">
                                @foreach(\App\Models\AuthGuardManifest::PLATFORMS as $platform)
                                    <option value="{{ $platform }}">{{ $platform }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">{{ __('messages.auth_guard.col_commit') }}</label>
                            <input type="text" name="commit_sha" class="form-control form-control-sm">
                        </div>
                        <div class="col-12">
                            <label class="form-label">{{ __('messages.auth_guard.col_hash') }}</label>
                            <input type="text" name="binary_hash" class="form-control form-control-sm font-monospace" pattern="[0-9a-fA-F]{64}" required>
                        </div>
                        <div class="col-12">
                            <button type="submit" class="btn btn-sm btn-primary">{{ __('messages.auth_guard.save_short') }}</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="card shadow-sm h-100">
                <div class="card-header">
                    <h2 class="h6 mb-0"><i class="bi bi-cloud-download me-2"></i>{{ __('messages.auth_guard.sync_manifest') }}</h2>
                </div>
                <div class="card-body">
                    <form action="{{ route('admin.auth-guard.manifests.sync') }}" method="POST">
                        @csrf
                        <label class="form-label">{{ __('messages.auth_guard.manifest_url') }}</label>
                        <input type="url" name="manifest_url" class="form-control form-control-sm mb-2"
                               placeholder="https://github.com/{{ $settings['github_repo'] }}/releases/latest/download/manifest.json" required>
                        <button type="submit" class="btn btn-sm btn-outline-primary">{{ __('messages.auth_guard.sync_btn') }}</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                <tr>
                    <th>{{ __('messages.auth_guard.col_version') }}</th>
                    <th>{{ __('messages.auth_guard.col_platform') }}</th>
                    <th>{{ __('messages.auth_guard.col_hash') }}</th>
                    <th>{{ __('messages.auth_guard.col_status') }}</th>
                    <th class="text-end">{{ __('messages.auth_guard.col_actions') }}</th>
                </tr>
                </thead>
                <tbody>
                @forelse($manifests as $manifest)
                    <tr>
                        <td class="fw-semibold">{{ $manifest->version }}</td>
                        <td><code>{{ $manifest->platform }}</code></td>
                        <td><code class="small user-select-all text-break">{{ $manifest->binary_hash }}</code></td>
                        <td>
                            <span class="badge {{ $manifest->is_active ? 'text-bg-success' : 'text-bg-secondary' }}">
                                {{ $manifest->is_active ? __('messages.auth_guard.token_active') : __('messages.auth_guard.inactive') }}
                            </span>
                        </td>
                        <td class="text-end">
                            <form action="{{ route('admin.auth-guard.manifests.toggle', $manifest) }}" method="POST" class="d-inline">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-outline-secondary">{{ __('messages.auth_guard.toggle') }}</button>
                            </form>
                            <form action="{{ route('admin.auth-guard.manifests.destroy', $manifest) }}" method="POST" class="d-inline">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger">{{ __('messages.auth_guard.delete') }}</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-body-secondary py-4">{{ __('messages.auth_guard.empty_manifests') }}</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if($manifests->hasPages())
            <div class="card-footer">{{ $manifests->withQueryString()->links() }}</div>
        @endif
    </div>
@endif

@if($activeTab === 'events')
    <div class="card shadow-sm mb-3">
        <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-2">
            <form action="{{ route('admin.auth-guard.tickets.revoke') }}" method="POST" class="d-flex gap-2 align-items-center">
                @csrf
                <input type="text" name="jti" class="form-control form-control-sm font-monospace" placeholder="JTI" required>
                <button type="submit" class="btn btn-sm btn-outline-warning">{{ __('messages.auth_guard.revoke_ticket') }}</button>
            </form>
            <form action="{{ route('admin.auth-guard.events.prune') }}" method="POST" class="d-flex gap-2 align-items-center">
                @csrf
                <input type="number" name="days" value="{{ $settings['event_retention_days'] }}" min="1" max="3650" class="form-control form-control-sm" style="width: 90px;">
                <button type="submit" class="btn btn-sm btn-outline-danger">{{ __('messages.auth_guard.prune_events') }}</button>
            </form>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="table-responsive">
            <table class="table table-sm table-hover align-middle mb-0">
                <thead>
                <tr>
                    <th>{{ __('messages.auth_guard.col_date') }}</th>
                    <th>{{ __('messages.auth_guard.col_event') }}</th>
                    <th>{{ __('messages.auth_guard.col_instance') }}</th>
                    <th>{{ __('messages.auth_guard.col_player') }}</th>
                    <th>{{ __('messages.auth_guard.col_reason') }}</th>
                    <th>{{ __('messages.auth_guard.col_jti') }}</th>
                </tr>
                </thead>
                <tbody>
                @forelse($events as $event)
                    <tr>
                        <td class="small">{{ $event->created_at?->format('Y-m-d H:i:s') }}</td>
                        <td><span class="badge text-bg-secondary">{{ $event->event }}</span></td>
                        <td class="small"><code>{{ $event->instance_slug ?? '—' }}</code></td>
                        <td class="small">{{ $event->username ?? '—' }}</td>
                        <td class="small"><code>{{ $event->reason ?? '—' }}</code></td>
                        <td class="small"><code>{{ $event->jti ? substr($event->jti, 0, 12) . '…' : '—' }}</code></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-body-secondary py-4">{{ __('messages.auth_guard.empty_events') }}</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if($events->hasPages())
            <div class="card-footer">{{ $events->withQueryString()->links() }}</div>
        @endif
    </div>
@endif
@endsection
