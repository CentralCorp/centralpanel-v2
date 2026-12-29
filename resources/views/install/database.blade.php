@extends('layouts.install')

@section('title', __('messages.install.title'))
@section('subtitle', __('messages.install.wizard_subtitle'))

@section('content')
<form method="POST" action="{{ route('install.store') }}" id="installForm" data-loading-label="{{ __('messages.install.installing') }}">
    @csrf

    <div class="panel-muted-surface p-3 mb-4">
        <h2 class="panel-section-title"><i class="bi bi-database"></i>{{ __('messages.install.database_section') }}</h2>

        <div class="alert alert-primary py-2 small mb-3">
            <i class="bi bi-lightbulb me-1"></i>
            {{ __('messages.install.sqlite_hint') }}
        </div>

        <div class="mb-3">
            <label for="type" class="form-label">{{ __('messages.install.database_type') }}</label>
            <select class="form-select" id="type" name="type" required>
                <option value="sqlite" {{ old('type', 'sqlite') == 'sqlite' ? 'selected' : '' }}>{{ __('messages.install.sqlite_recommended') }}</option>
                @foreach($databaseDrivers as $key => $name)
                    @if($key !== 'sqlite')
                        <option value="{{ $key }}" {{ old('type') == $key ? 'selected' : '' }}>{{ $name }}</option>
                    @endif
                @endforeach
            </select>
        </div>

        <div id="database-config" class="d-none">
            <div class="row g-3">
                <div class="col-md-8">
                    <label for="host" class="form-label">{{ __('messages.install.database_host') }}</label>
                    <input type="text" class="form-control" id="host" name="host" value="{{ old('host', 'localhost') }}">
                </div>
                <div class="col-md-4">
                    <label for="port" class="form-label">{{ __('messages.install.database_port') }}</label>
                    <input type="number" class="form-control" id="port" name="port" value="{{ old('port', '3306') }}">
                </div>
                <div class="col-12">
                    <label for="database" class="form-label">{{ __('messages.install.database_name') }}</label>
                    <input type="text" class="form-control" id="database" name="database" value="{{ old('database') }}" placeholder="centralcorp_panel">
                </div>
                <div class="col-md-6">
                    <label for="user" class="form-label">{{ __('messages.install.database_user') }}</label>
                    <input type="text" class="form-control" id="user" name="user" value="{{ old('user') }}" placeholder="root">
                </div>
                <div class="col-md-6">
                    <label for="db_password" class="form-label">{{ __('messages.install.database_password') }}</label>
                    <input type="password" class="form-control" id="db_password" name="db_password">
                </div>
            </div>
        </div>
    </div>

    <div class="panel-muted-surface p-3 mb-4">
        <h2 class="panel-section-title"><i class="bi bi-person-badge"></i>{{ __('messages.install.admin_section') }}</h2>

        <div class="mb-3">
            <label for="name" class="form-label">{{ __('messages.install.admin_username') }}</label>
            <input type="text" class="form-control" id="name" name="name" value="{{ old('name') }}" required placeholder="admin">
        </div>
        <div class="mb-3">
            <label for="email" class="form-label">{{ __('messages.install.admin_email') }}</label>
            <input type="email" class="form-control" id="email" name="email" value="{{ old('email') }}" required placeholder="admin@example.com">
        </div>
        <div class="row g-3">
            <div class="col-md-6">
                <label for="password" class="form-label">{{ __('messages.install.admin_password') }}</label>
                <input type="password" class="form-control" id="password" name="password" required placeholder="••••••••">
            </div>
            <div class="col-md-6">
                <label for="password_confirmation" class="form-label">{{ __('messages.install.admin_password_confirm') }}</label>
                <input type="password" class="form-control" id="password_confirmation" name="password_confirmation" required placeholder="••••••••">
            </div>
        </div>
        <div class="form-text">{{ __('messages.install.password_min') }}</div>
    </div>

    <button type="submit" class="btn btn-primary btn-icon w-100">
        <i class="bi bi-rocket-takeoff"></i>
        {{ __('messages.install.install_button') }}
    </button>
</form>
@endsection

@push('scripts')
<script src="{{ parse_url(asset('assets/js/panel.js'), PHP_URL_PATH) ?: '/assets/js/panel.js' }}?v={{ rawurlencode(\App\Support\PanelVersion::current()) }}"></script>
<script>
    const typeSelect = document.getElementById('type');
    const dbConfig = document.getElementById('database-config');

    function toggleDbConfig() {
        dbConfig.classList.toggle('d-none', typeSelect.value === 'sqlite');
    }

    typeSelect.addEventListener('change', toggleDbConfig);
    toggleDbConfig();
</script>
@endpush
