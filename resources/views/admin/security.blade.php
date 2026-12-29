@extends('layouts.admin')

@section('title', __('messages.security.title'))
@section('page-title', __('messages.security.header'))

@section('content')
@php
    $globalBypassRoles = $securityOptions->maintenance_bypass_roles ?? [];
    $globalExtraRoles = array_values(array_diff($globalBypassRoles, $availableRoles ?? []));
    $globalBypassUsers = implode(', ', $securityOptions->maintenance_bypass_users ?? []);
@endphp

<div class="alert alert-info small py-2 mb-3 d-flex align-items-center justify-content-between flex-wrap gap-2">
    <div class="d-flex align-items-center gap-2">
        <i class="bi bi-info-circle"></i>
        <span>{{ __('messages.security.global_only_hint') }}</span>
    </div>
    @if(!Auth::user() || Auth::user()->hasPermission('auth_guard.manage'))
        <a href="{{ route('admin.auth-guard') }}" class="btn btn-sm btn-outline-primary">
            <i class="bi bi-shield-check me-1"></i>{{ __('messages.sidebar.auth_guard') }}
        </a>
    @endif
</div>

<div class="card shadow-sm">
    <div class="card-header">
        <h2 class="h5 mb-0">
            <i class="bi bi-shield-lock me-2"></i>{{ __('messages.security.global_section') }}
        </h2>
    </div>
    <div class="card-body">
        <form action="{{ route('admin.security.update') }}" method="POST">
            @csrf
            <input type="hidden" name="scope" value="global">
            <input type="hidden" name="bypass_submitted" value="1">

            <div class="panel-muted-surface p-3 mb-4">
                <div class="form-check form-switch">
                    <input type="hidden" name="maintenance" value="0">
                    <input type="checkbox"
                           class="form-check-input"
                           id="maintenance"
                           name="maintenance"
                           value="1"
                           {{ old('maintenance', $securityOptions->maintenance) ? 'checked' : '' }}>
                    <label class="form-check-label fw-semibold" for="maintenance">
                        {{ __('messages.security.maintenance_enable') }}
                    </label>
                    <div class="form-text">{{ __('messages.security.maintenance_desc') }}</div>
                </div>
            </div>

            <div class="mb-3">
                <label for="maintenance_message" class="form-label">{{ __('messages.security.maintenance_msg') }}</label>
                <input type="text"
                       class="form-control"
                       id="maintenance_message"
                       name="maintenance_message"
                       value="{{ old('maintenance_message', $securityOptions->maintenance_message) }}"
                       required
                       placeholder="{{ __('messages.security.maintenance_placeholder') }}">
            </div>

            <div class="mb-3">
                <label class="form-label">{{ __('messages.security.bypass_roles_label') }}</label>
                @if(!empty($availableRoles))
                    <div class="d-flex flex-wrap gap-3 mb-2">
                        @foreach($availableRoles as $roleName)
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="maintenance_bypass_roles[]"
                                       value="{{ $roleName }}" id="global_role_{{ $loop->index }}"
                                       {{ in_array($roleName, $globalBypassRoles, true) ? 'checked' : '' }}>
                                <label class="form-check-label" for="global_role_{{ $loop->index }}">{{ $roleName }}</label>
                            </div>
                        @endforeach
                    </div>
                @endif
                <input type="text" class="form-control form-control-sm" name="maintenance_bypass_roles_text"
                       value="{{ implode(', ', $globalExtraRoles) }}"
                       placeholder="{{ __('messages.security.bypass_roles_extra_placeholder') }}">
                @if(!empty($panelBypassRoles))
                    <div class="alert alert-warning py-2 px-3 mt-2 mb-0 small">
                        <i class="bi bi-info-circle me-1"></i>
                        {{ __('messages.security.panel_bypass_roles') }} <strong>{{ implode(', ', $panelBypassRoles) }}</strong>.
                        <a href="{{ route('admin.roles') }}" class="alert-link ms-1">{{ __('messages.security.edit_roles') }}</a>
                    </div>
                @endif
            </div>

            <div class="mb-4">
                <label for="maintenance_bypass_users_text" class="form-label">{{ __('messages.security.bypass_users_label') }}</label>
                @php
                    $currentGlobalBypassUsers = old('maintenance_bypass_users_text') !== null
                        ? array_filter(array_map('trim', preg_split('/[,;\r\n]+/', (string) old('maintenance_bypass_users_text')) ?: []))
                        : ($securityOptions->maintenance_bypass_users ?? []);
                @endphp
                @include('admin.partials.microsoft-user-picker', [
                    'inputId' => 'maintenance_bypass_users_text',
                    'microsoftPlayers' => $microsoftPlayers ?? collect(),
                    'currentUsers' => $currentGlobalBypassUsers,
                ])
                @include('admin.partials.azuriom-api-user-picker', ['inputId' => 'maintenance_bypass_users_text', 'hasAzuriomApi' => $hasAzuriomApi ?? false])
                <input type="text" class="form-control" id="maintenance_bypass_users_text" name="maintenance_bypass_users_text"
                       value="{{ old('maintenance_bypass_users_text', $globalBypassUsers) }}"
                       placeholder="{{ __('messages.security.bypass_users_placeholder') }}">
                <div class="form-text">{{ __('messages.security.bypass_users_hint') }}</div>
            </div>

            <button type="submit" class="btn btn-primary btn-icon">
                <i class="bi bi-save"></i>
                {{ __('messages.common.update') }}
            </button>
        </form>
    </div>
</div>
@endsection
