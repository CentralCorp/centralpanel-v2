@php
    $isEdit = isset($instance);
@endphp

<div class="row g-4">
    <div class="col-12 col-lg-8">
        <div class="card shadow-sm mb-4">
            <div class="card-header">
                <h2 class="h5 mb-0">{{ __('messages.sidebar.general') }}</h2>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="name" class="form-label">{{ __('messages.instances.name') }}</label>
                        <input type="text" class="form-control" id="name" name="name"
                               value="{{ old('name', $instance->name ?? '') }}" required placeholder="{{ __('messages.instances.name_placeholder') }}">
                    </div>

                    <div class="col-md-6">
                        <label for="slug" class="form-label">{{ __('messages.instances.slug') }}</label>
                        <input type="text" class="form-control font-monospace" id="slug" name="slug"
                               value="{{ old('slug', $instance->slug ?? '') }}" placeholder="{{ __('messages.instances.slug_placeholder') }}">
                        <div class="form-text">{{ __('messages.instances.slug_help') }}</div>
                    </div>

                    <div class="col-12">
                        <label for="description" class="form-label">{{ __('messages.instances.description') }}</label>
                        <textarea class="form-control" id="description" name="description" rows="2">{{ old('description', $instance->description ?? '') }}</textarea>
                    </div>

                    <div class="col-md-6">
                        <label for="icon" class="form-label">{{ __('messages.instances.icon') }}</label>
                        <input type="file" class="form-control" id="icon" name="icon" accept="image/*">
                        @if($isEdit && $instance->icon_path)
                            <div class="d-flex align-items-center gap-2 mt-2">
                                <img src="{{ parse_url(asset('storage/' . $instance->icon_path), PHP_URL_PATH) ?: '/storage/' . $instance->icon_path }}" alt="" width="36" height="36" class="rounded">
                                <div class="form-check">
                                    <input type="checkbox" class="form-check-input" name="remove_icon" value="1" id="remove_icon">
                                    <label class="form-check-label small" for="remove_icon">{{ __('messages.instances.remove_icon') }}</label>
                                </div>
                            </div>
                        @endif
                    </div>

                    <div class="col-md-6">
                        <label for="background" class="form-label">{{ __('messages.instances.background') }}</label>
                        <input type="file" class="form-control" id="background" name="background" accept="image/*">
                        @if($isEdit && $instance->background_path)
                            <div class="d-flex align-items-center gap-2 mt-2">
                                <img src="{{ parse_url(asset('storage/' . $instance->background_path), PHP_URL_PATH) ?: '/storage/' . $instance->background_path }}" alt="" width="64" height="36" class="rounded" style="object-fit: cover;">
                                <div class="form-check">
                                    <input type="checkbox" class="form-check-input" name="remove_background" value="1" id="remove_background">
                                    <label class="form-check-label small" for="remove_background">{{ __('messages.instances.remove_background') }}</label>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

    </div>

    <div class="col-12 col-lg-4">
        <div class="card shadow-sm mb-4">
            <div class="card-header">
                <h2 class="h5 mb-0">{{ __('messages.common.status') }}</h2>
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <label for="position" class="form-label">{{ __('messages.instances.position') }}</label>
                    <input type="number" class="form-control" id="position" name="position" min="0" max="9999"
                           value="{{ old('position', $instance->position ?? 0) }}">
                </div>

                <div class="form-check form-switch mb-3">
                    <input type="hidden" name="is_enabled" value="0">
                    <input type="checkbox" class="form-check-input" id="is_enabled" name="is_enabled" value="1"
                           {{ old('is_enabled', $instance->is_enabled ?? true) ? 'checked' : '' }}>
                    <label class="form-check-label" for="is_enabled">{{ __('messages.instances.is_enabled') }}</label>
                </div>

                <div class="form-check form-switch">
                    <input type="hidden" name="is_default" value="0">
                    <input type="checkbox" class="form-check-input" id="is_default" name="is_default" value="1"
                           {{ old('is_default', $instance->is_default ?? false) ? 'checked' : '' }}>
                    <label class="form-check-label" for="is_default">{{ __('messages.instances.is_default') }}</label>
                </div>
            </div>
        </div>

        @if($isEdit)
            <div class="card shadow-sm mb-4">
                <div class="card-header">
                    <h2 class="h5 mb-0">{{ __('messages.instances.server_section') }}</h2>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <label for="server_id" class="form-label">{{ __('messages.instances.server') }}</label>
                        <select class="form-select" id="server_id" name="server_id">
                            <option value="">{{ __('messages.instances.no_server') }}</option>
                            @foreach($servers as $srv)
                                <option value="{{ $srv->id }}" {{ (string) old('server_id', $instance->server_id ?? '') === (string) $srv->id ? 'selected' : '' }}>
                                    {{ $srv->server_name }} ({{ $srv->server_ip }}:{{ $srv->server_port }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-check form-switch mb-3">
                        <input type="hidden" name="auto_connect" value="0">
                        <input type="checkbox" class="form-check-input" id="auto_connect" name="auto_connect" value="1"
                               {{ old('auto_connect', $instance->auto_connect ?? false) ? 'checked' : '' }}>
                        <label class="form-check-label" for="auto_connect">{{ __('messages.instances.auto_connect') }}</label>
                    </div>

                    <div class="mb-0">
                        <label for="auth_guard_mode" class="form-label">{{ __('messages.auth_guard.instance_mode_label') }}</label>
                        <select class="form-select" id="auth_guard_mode" name="auth_guard_mode">
                            @foreach(['inherit', 'strict', 'permissive', 'off'] as $modeOption)
                                <option value="{{ $modeOption }}" {{ old('auth_guard_mode', $instance->auth_guard_mode ?? 'inherit') === $modeOption ? 'selected' : '' }}>
                                    {{ __('messages.auth_guard.mode_' . $modeOption) }}
                                </option>
                            @endforeach
                        </select>
                        <div class="form-text">{{ __('messages.auth_guard.instance_mode_hint') }}</div>
                    </div>
                </div>
            </div>
        @endif

        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-primary btn-icon flex-grow-1">
                <i class="bi bi-save"></i>
                {{ __('messages.common.save') }}
            </button>
            <a href="{{ route('admin.instances') }}" class="btn btn-outline-secondary">
                {{ __('messages.common.cancel') }}
            </a>
        </div>
    </div>
</div>
