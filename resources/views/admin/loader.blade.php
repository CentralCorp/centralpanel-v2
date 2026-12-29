@extends('layouts.admin')

@section('title', __('messages.loader.title'))
@section('page-title', __('messages.loader.title'))

@section('content')
@if(isset($activeInstance))
    <div class="alert alert-info d-flex justify-content-between align-items-center mb-3">
        <span>
            <i class="bi bi-layers me-2"></i>
            {{ __('messages.loader.active_instance_hint', ['name' => $activeInstance->name, 'slug' => $activeInstance->slug]) }}
        </span>
        <a href="{{ route('admin.instances.edit', $activeInstance) }}" class="btn btn-sm btn-outline-primary btn-icon">
            <i class="bi bi-pencil"></i>
            {{ __('messages.common.edit') }}
        </a>
    </div>
@endif

<div class="card shadow-sm">
    <div class="card-body">
        <form method="POST" action="{{ route('admin.loader.update') }}">
            @csrf

            <div class="row g-3">
                <div class="col-md-6">
                    <label for="minecraft_version" class="form-label">{{ __('messages.loader.minecraft_version') }}</label>
                    <input type="text" class="form-control" id="minecraft_version" name="minecraft_version"
                           placeholder="ex: 1.20.1" value="{{ old('minecraft_version', $row->minecraft_version ?? '') }}" required>
                </div>

                <div class="col-md-6">
                    <label for="loader-type" class="form-label">{{ __('messages.loader.loader_type') }}</label>
                    @php
                        $rawLoaderType = strtolower((string) old('loader_type', $row->loader_type ?? ''));
                        $isVanillaInitial = !(old('loader_activation', $row->loader_activation ?? true)) || $rawLoaderType === 'vanilla';
                        $selectedLoaderType = $isVanillaInitial ? 'vanilla' : $rawLoaderType;
                    @endphp
                    <select class="form-select" id="loader-type" name="loader_type">
                        <option value="vanilla" {{ $selectedLoaderType === 'vanilla' ? 'selected' : '' }}>
                            {{ __('messages.loader.vanilla_label') }}
                        </option>
                        @foreach (['forge' => 'Forge', 'fabric' => 'Fabric', 'legacyfabric' => 'LegacyFabric', 'neoForge' => 'NeoForge', 'quilt' => 'Quilt'] as $type => $label)
                            <option value="{{ $type }}" {{ $selectedLoaderType === strtolower($type) ? 'selected' : '' }}>
                                {{ $label }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-8 {{ $selectedLoaderType === 'vanilla' ? 'd-none' : '' }}" id="loader-build-group">
                    <label for="loader-build-version" class="form-label">{{ __('messages.loader.build_version') }}</label>
                    <select class="form-select" id="loader-build-version" name="loader_forge_version"></select>
                    <input type="text" class="form-control d-none" id="loader-build-version-input"
                           name="loader_build_version"
                           value="{{ old('loader_build_version', $row->loader_build_version ?? '') }}">
                </div>

                <div class="col-md-4">
                    <label for="java_version" class="form-label">{{ __('messages.loader.java_version') }}</label>
                    <input type="number" class="form-control" id="java_version" name="java_version" min="8" max="30"
                           placeholder="17, 21"
                           value="{{ old('java_version', $row->java_version ?? '') }}">
                    <div class="form-text">{{ __('messages.loader.java_version_help') }}</div>
                </div>

                <div class="col-12 {{ $selectedLoaderType === 'legacyfabric' ? '' : 'd-none' }}" id="legacyfabric-note">
                    <div class="alert alert-info py-2 px-3 mb-0 small">
                        <i class="bi bi-info-circle me-1"></i>{{ __('messages.loader.legacyfabric_hint') }}
                    </div>
                </div>

                <div class="col-md-6">
                    <label for="min_ram" class="form-label">{{ __('messages.instances.min_ram') }}</label>
                    <input type="number" class="form-control" id="min_ram" name="min_ram" min="512" max="65536" step="128"
                           value="{{ old('min_ram', $row->min_ram ?? 2048) }}">
                </div>

                <div class="col-md-6">
                    <label for="max_ram" class="form-label">{{ __('messages.instances.max_ram') }}</label>
                    <input type="number" class="form-control" id="max_ram" name="max_ram" min="512" max="65536" step="128"
                           value="{{ old('max_ram', $row->max_ram ?? 4096) }}">
                </div>

                <div class="col-12">
                    <div class="panel-muted-surface p-3">
                        <div class="row g-2">
                            <div class="col-md-6">
                                <div class="form-check form-switch">
                                    <input type="hidden" name="embedded_java" value="0">
                                    <input type="checkbox" class="form-check-input" id="embedded-java" name="embedded_java"
                                           value="1" {{ old('embedded_java', $row->embedded_java ?? true) ? 'checked' : '' }}>
                                    <label class="form-check-label" for="embedded-java">{{ __('messages.instances.embedded_java') }}</label>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-check form-switch">
                                    <input type="hidden" name="file_verification" value="0">
                                    <input type="checkbox" class="form-check-input" id="file-verification" name="file_verification"
                                           value="1" {{ old('file_verification', $row->file_verification ?? true) ? 'checked' : '' }}>
                                    <label class="form-check-label" for="file-verification">{{ __('messages.instances.file_verification') }}</label>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-md-6">
                    <label for="jvm_args_text" class="form-label">{{ __('messages.loader.jvm_args') }}</label>
                    <textarea class="form-control font-monospace" id="jvm_args_text" name="jvm_args_text" rows="3"
                              placeholder="-XX:+UseG1GC">{{ old('jvm_args_text', is_array($row->jvm_args ?? null) ? implode("\n", $row->jvm_args) : '') }}</textarea>
                    <div class="form-text">{{ __('messages.loader.jvm_args_help') }}</div>
                </div>

                <div class="col-md-6">
                    <label for="game_args_text" class="form-label">{{ __('messages.loader.game_args') }}</label>
                    <textarea class="form-control font-monospace" id="game_args_text" name="game_args_text" rows="3">{{ old('game_args_text', is_array($row->game_args ?? null) ? implode("\n", $row->game_args) : '') }}</textarea>
                </div>
            </div>

            <button type="submit" class="btn btn-primary btn-icon mt-4">
                <i class="bi bi-save"></i>
                {{ __('messages.common.save') }}
            </button>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const loaderType = document.getElementById('loader-type');
        const mcVersion = document.getElementById('minecraft_version');
        const buildGroup = document.getElementById('loader-build-group');
        const buildSelect = document.getElementById('loader-build-version');
        const buildInput = document.getElementById('loader-build-version-input');
        const currentVersion = @json($row->loader_forge_version ?? $row->loader_build_version ?? '');
        const endpoints = {
            forge: @json(route('admin.loader.builds', [], false)),
            fabric: @json(route('admin.loader.fabric-versions', [], false)),
            neoforge: @json(route('admin.loader.neoforge-versions', [], false)),
            quilt: @json(route('admin.loader.quilt-versions', [], false)),
            legacyfabric: @json(route('admin.loader.legacyfabric-versions', [], false)),
        };
        let mcDebounceTimer = null;

        function toggleBuildInputs(showSelect) {
            buildSelect.classList.toggle('d-none', !showSelect);
            buildInput.classList.toggle('d-none', showSelect);
        }

        function setLoading() {
            toggleBuildInputs(true);
            buildSelect.innerHTML = '<option>{{ __('messages.common.loading') }}</option>';
        }

        function syncBuildVersion() {
            if ((loaderType.value || '').toLowerCase() === 'vanilla') {
                buildInput.value = '';
                return;
            }
            if (!buildSelect.classList.contains('d-none')) {
                buildInput.value = buildSelect.value;
            }
        }

        function renderBuilds(builds, mapper) {
            if (!builds || builds.length === 0) {
                toggleBuildInputs(false);
                return;
            }
            buildSelect.innerHTML = '';
            builds.forEach((build) => {
                const value = mapper(build);
                if (!value) return;
                const option = document.createElement('option');
                option.value = value;
                option.text = value;
                if (value === currentVersion) option.selected = true;
                buildSelect.appendChild(option);
            });
            if (buildSelect.options.length === 0) {
                toggleBuildInputs(false);
                return;
            }
            toggleBuildInputs(true);
            syncBuildVersion();
        }

        function loadVersionedBuilds(endpointUrl, version) {
            const cleanVersion = (version || '').trim();
            if (!cleanVersion) {
                toggleBuildInputs(false);
                return;
            }
            setLoading();
            fetch(`${endpointUrl}?mc_version=${encodeURIComponent(cleanVersion)}`)
                .then(response => response.json())
                .then(data => renderBuilds(data.builds || data.versions || [], item => typeof item === 'string' ? item : item.version))
                .catch(() => toggleBuildInputs(false));
        }

        function loadFabricVersions() {
            setLoading();
            fetch(endpoints.fabric)
                .then(response => response.json())
                .then(data => renderBuilds(data.versions || [], version => typeof version === 'string' ? version : version.version))
                .catch(() => toggleBuildInputs(false));
        }

        function refreshBuildSource() {
            const normalizedType = (loaderType.value || '').toLowerCase();
            const lfNote = document.getElementById('legacyfabric-note');
            if (lfNote) lfNote.classList.toggle('d-none', normalizedType !== 'legacyfabric');
            if (normalizedType === 'vanilla') {
                buildGroup.classList.add('d-none');
                buildInput.value = '';
                buildSelect.disabled = true;
                buildInput.disabled = true;
                return;
            }
            buildGroup.classList.remove('d-none');
            buildSelect.disabled = false;
            buildInput.disabled = false;

            switch (normalizedType) {
                case 'forge':
                    loadVersionedBuilds(endpoints.forge, mcVersion.value);
                    break;
                case 'neoforge':
                    loadVersionedBuilds(endpoints.neoforge, mcVersion.value);
                    break;
                case 'quilt':
                    loadVersionedBuilds(endpoints.quilt, mcVersion.value);
                    break;
                case 'legacyfabric':
                    loadVersionedBuilds(endpoints.legacyfabric, mcVersion.value);
                    break;
                case 'fabric':
                    loadFabricVersions();
                    break;
                default:
                    toggleBuildInputs(false);
            }
        }

        loaderType.addEventListener('change', refreshBuildSource);
        mcVersion.addEventListener('input', () => {
            const normalizedType = (loaderType.value || '').toLowerCase();
            if (['forge', 'neoforge', 'quilt', 'legacyfabric'].includes(normalizedType)) {
                clearTimeout(mcDebounceTimer);
                mcDebounceTimer = setTimeout(refreshBuildSource, 300);
            }
        });
        buildSelect.addEventListener('change', syncBuildVersion);
        buildSelect.closest('form').addEventListener('submit', syncBuildVersion);

        refreshBuildSource();
    });
</script>
@endpush
