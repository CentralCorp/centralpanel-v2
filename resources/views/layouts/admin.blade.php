<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', config('app.name', 'CentralCorp Panel'))</title>

    @php
        $assetVersion = rawurlencode(\App\Support\PanelVersion::current());
    @endphp

    <script>
        (function() {
            document.documentElement.setAttribute('data-bs-theme', localStorage.getItem('theme') || 'light');
        })();
    </script>

    <link rel="preconnect" href="https://cdn.jsdelivr.net">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="{{ parse_url(asset('assets/vendor/admin.css'), PHP_URL_PATH) ?: '/assets/vendor/admin.css' }}?v={{ $assetVersion }}">
    <link id="file-manager-css" rel="stylesheet" href="{{ parse_url(asset('vendor/file-manager/css/file-manager.css'), PHP_URL_PATH) ?: '/vendor/file-manager/css/file-manager.css' }}?v={{ $assetVersion }}">
    <link id="file-manager-dark-css" rel="stylesheet" href="{{ parse_url(asset('vendor/file-manager/css/file-manager-dark.css'), PHP_URL_PATH) ?: '/vendor/file-manager/css/file-manager-dark.css' }}?v={{ $assetVersion }}" disabled>
    <link rel="stylesheet" href="{{ parse_url(asset('assets/css/app.css'), PHP_URL_PATH) ?: '/assets/css/app.css' }}?v={{ $assetVersion }}">
    @stack('styles')
</head>

@php
    $authUser = Auth::user();
    $navGroups = [
        __('messages.sidebar.group_overview') => [
            ['route' => 'admin.index', 'icon' => 'bi-speedometer2', 'label' => __('messages.dashboard.title'), 'match' => ['admin.index'], 'perm' => 'dashboard.view'],
        ],
        __('messages.sidebar.group_content') => [
            ['route' => 'admin.instances', 'icon' => 'bi-layers', 'label' => __('messages.sidebar.instances'), 'match' => ['admin.instances*', 'admin.loader*', 'admin.mods*', 'admin.ignore*', 'admin.whitelist*'], 'perm' => 'instances.manage'],
            ['route' => 'admin.curseforge', 'icon' => 'bi-fire', 'label' => __('messages.sidebar.curseforge'), 'match' => ['admin.curseforge*'], 'perm' => 'curseforge.manage'],
            ['route' => 'admin.file-manager', 'icon' => 'bi-folder', 'label' => __('messages.sidebar.file_manager'), 'match' => ['admin.file-manager*'], 'perm' => 'file_manager.manage'],
            ['route' => 'admin.ui-builder', 'icon' => 'bi-brush', 'label' => __('messages.sidebar.interface'), 'match' => ['admin.ui-builder*', 'admin.bg*', 'admin.news*'], 'perm' => 'ui_builder.manage'],
        ],
        __('messages.sidebar.group_game') => [
            ['route' => 'admin.general', 'icon' => 'bi-sliders', 'label' => __('messages.sidebar.server_config'), 'match' => ['admin.general*', 'admin.rpc*', 'admin.server*', 'admin.security*', 'admin.auth-guard*'], 'perm' => 'general.manage'],
            ['route' => 'admin.cdn', 'icon' => 'bi-cloud-check', 'label' => __('messages.sidebar.cdn'), 'match' => ['admin.cdn*'], 'perm' => 'cdn.manage'],
            ['route' => 'admin.players', 'icon' => 'bi-controller', 'label' => __('messages.sidebar.players'), 'match' => ['admin.players*', 'admin.roles*'], 'perm' => 'players.manage'],
        ],
        __('messages.sidebar.group_admin') => [
            ['route' => 'admin.users', 'icon' => 'bi-shield-check', 'label' => __('messages.sidebar.access_control'), 'match' => ['admin.users*', 'admin.panel-roles*'], 'perm' => 'users.manage'],
            ['route' => 'admin.audit-logs', 'icon' => 'bi-journal-text', 'label' => __('messages.sidebar.logs_hub'), 'match' => ['admin.audit-logs*', 'admin.player-logs*'], 'perm' => 'audit_logs.view'],
            ['route' => 'admin.config', 'icon' => 'bi-gear', 'label' => __('messages.sidebar.system'), 'match' => ['admin.config*', 'admin.update*'], 'perm' => 'config.manage'],
        ],
    ];

    $navInstances = \App\Support\ActiveInstance::all();
    $currentActiveInstance = $navInstances->isNotEmpty() ? \App\Support\ActiveInstance::current() : null;
@endphp

<body>
<div class="wrapper">
    <nav id="sidebar" class="sidebar js-sidebar">
        <div class="sidebar-content js-simplebar">
            <a class="sidebar-brand text-white" href="{{ route('admin.index') }}" aria-label="{{ config('app.name', 'CentralCorp Panel') }}">
                <img src="{{ parse_url(asset('assets/img/logo.png'), PHP_URL_PATH) ?: '/assets/img/logo.png' }}?v={{ $assetVersion }}" alt="{{ config('app.name', 'CentralCorp Panel') }}" class="sidebar-brand-img">
            </a>

            <ul class="sidebar-nav">
                @foreach($navGroups as $header => $items)
                    @php
                        $visibleItems = array_filter($items, static function (array $item) use ($authUser): bool {
                            if (($item['optional'] ?? false) && !Route::has($item['route'])) {
                                return false;
                            }
                            return !$authUser || $authUser->hasPermission($item['perm']);
                        });
                    @endphp
                    @continue(empty($visibleItems))
                    <li class="sidebar-header">{{ $header }}</li>
                    @foreach($visibleItems as $item)
                        @php
                            $patterns = is_array($item['match']) ? $item['match'] : [$item['match']];
                            $isActive = request()->routeIs(...$patterns);
                        @endphp
                        <li class="sidebar-item">
                            <a class="sidebar-link {{ $isActive ? 'active' : '' }}" href="{{ route($item['route']) }}">
                                <i class="bi {{ $item['icon'] }} align-middle"></i>
                                <span class="align-middle">{{ $item['label'] }}</span>
                            </a>
                        </li>
                    @endforeach
                @endforeach
            </ul>
        </div>
    </nav>

    <div class="main">
        <nav class="navbar navbar-expand navbar-bgw bg-body">
            <button class="sidebar-toggle js-sidebar-toggle btn btn-link text-body" type="button" aria-label="{{ __('messages.common.menu') }}">
                <i class="hamburger align-self-center"></i>
            </button>

            <div class="d-none d-md-flex align-items-center gap-2">
                <a href="https://discord.gg/VCmNXHvf77" class="btn btn-outline-primary btn-sm btn-icon" target="_blank" rel="noopener noreferrer">
                    <i class="bi bi-discord"></i>
                    {{ __('messages.navbar.discord') }}
                </a>
                <a href="https://centralcorp.github.io/" class="btn btn-outline-secondary btn-sm btn-icon" target="_blank" rel="noopener noreferrer">
                    <i class="bi bi-journals"></i>
                    {{ __('messages.navbar.documentation') }}
                </a>
            </div>

            <div class="ms-auto d-flex align-items-center gap-2">
                @if($currentActiveInstance)
                    <div class="dropdown">
                        <button class="btn btn-outline-primary btn-sm dropdown-toggle btn-icon" type="button" id="instanceSwitcherDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="bi bi-layers"></i>
                            <span class="d-none d-sm-inline">{{ __('messages.sidebar.active_instance') }} :</span>
                            <strong>{{ $currentActiveInstance->name }}</strong>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm" aria-labelledby="instanceSwitcherDropdown">
                            @foreach($navInstances as $inst)
                                <li>
                                    <form action="{{ route('admin.instances.switch') }}" method="POST">
                                        @csrf
                                        <input type="hidden" name="instance_id" value="{{ $inst->id }}">
                                        <button type="submit" class="dropdown-item d-flex justify-content-between align-items-center gap-3 {{ $inst->id === $currentActiveInstance->id ? 'active' : '' }}">
                                            <span>
                                                <i class="bi {{ $inst->id === $currentActiveInstance->id ? 'bi-check2-circle' : 'bi-box' }} me-2"></i>
                                                {{ $inst->name }}
                                            </span>
                                            <span class="small opacity-75">{{ $inst->minecraft_version }}</span>
                                        </button>
                                    </form>
                                </li>
                            @endforeach
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <a class="dropdown-item" href="{{ route('admin.instances') }}">
                                    <i class="bi bi-gear me-2"></i>{{ __('messages.sidebar.manage_instances') }}
                                </a>
                            </li>
                        </ul>
                    </div>
                @endif

                <button class="btn btn-outline-secondary btn-square"
                        id="themeToggle"
                        type="button"
                        data-bs-toggle="tooltip"
                        data-bs-placement="bottom"
                        data-theme-dark-label="{{ __('messages.navbar.theme_dark') }}"
                        data-theme-light-label="{{ __('messages.navbar.theme_light') }}"
                        aria-label="{{ __('messages.navbar.theme_dark') }}">
                    <i id="themeIcon" class="bi bi-moon-stars"></i>
                </button>

                @include('partials.lang-switcher', ['id' => 'langDropdown'])

                <div class="dropdown">
                    <button class="btn btn-primary btn-sm dropdown-toggle d-inline-flex align-items-center gap-1" type="button" id="userDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                        {{ Auth::user()->name }}
                        @if(Auth::user()->hasTwoFactorEnabled())
                            <i class="bi bi-shield-check small" title="{{ __('messages.two_factor.status_enabled') }}"></i>
                        @elseif(Auth::user()->isTwoFactorRequired())
                            <i class="bi bi-exclamation-triangle-fill text-warning small" title="{{ __('messages.two_factor.status_required_pending') }}"></i>
                        @endif
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="userDropdown">
                        <li>
                            <a class="dropdown-item" href="{{ route('admin.profile') }}">
                                <i class="bi bi-person-gear me-2"></i>{{ __('messages.profile.title') }}
                            </a>
                        </li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <a class="dropdown-item" href="{{ route('logout') }}"
                               onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
                                <i class="bi bi-box-arrow-right me-2"></i>{{ __('messages.navbar.logout') }}
                            </a>
                            <form id="logout-form" action="{{ route('logout') }}" method="POST" class="d-none">
                                @csrf
                            </form>
                        </li>
                    </ul>
                </div>
            </div>
        </nav>

        <main class="content">
            <div class="container-fluid">
                @if(View::hasSection('page-title'))
                    <x-admin.page-header :title="trim($__env->yieldContent('page-title'))" />
                @endif

                @php
                    $sectionTabGroups = [
                        ['match' => ['admin.instances*', 'admin.loader*', 'admin.mods*', 'admin.ignore*', 'admin.whitelist*'], 'items' => [
                            ['route' => 'admin.instances', 'match' => ['admin.instances', 'admin.instances.create', 'admin.instances.edit'], 'icon' => 'bi-layers', 'label' => __('messages.sidebar.instances'), 'perm' => 'instances.manage'],
                            ['route' => 'admin.loader', 'match' => 'admin.loader*', 'icon' => 'bi-cloud-arrow-down', 'label' => __('messages.sidebar.loader'), 'perm' => 'loader.manage'],
                            ['route' => 'admin.mods', 'match' => 'admin.mods*', 'icon' => 'bi-box-seam', 'label' => __('messages.sidebar.optional_mods'), 'perm' => 'mods.manage'],
                            ['route' => 'admin.ignore', 'match' => 'admin.ignore*', 'icon' => 'bi-slash-circle', 'label' => __('messages.sidebar.ignore'), 'perm' => 'ignore.manage'],
                            ['route' => 'admin.whitelist', 'match' => 'admin.whitelist*', 'icon' => 'bi-list-check', 'label' => __('messages.sidebar.whitelist'), 'perm' => 'whitelist.manage'],
                            ['route' => 'admin.instances.maintenance', 'match' => 'admin.instances.maintenance*', 'icon' => 'bi-cone-striped', 'label' => __('messages.sidebar.maintenance'), 'perm' => 'instances.manage'],
                        ]],
                        ['match' => ['admin.ui-builder*', 'admin.bg*', 'admin.news*'], 'items' => [
                            ['route' => 'admin.ui-builder', 'match' => 'admin.ui-builder*', 'icon' => 'bi-brush', 'label' => __('messages.sidebar.ui_builder'), 'perm' => 'ui_builder.manage'],
                            ['route' => 'admin.bg', 'match' => 'admin.bg*', 'icon' => 'bi-image', 'label' => __('messages.sidebar.background'), 'perm' => 'bg.manage'],
                            ['route' => 'admin.news', 'match' => 'admin.news*', 'icon' => 'bi-newspaper', 'label' => __('messages.sidebar.news'), 'perm' => 'news.manage'],
                        ]],
                        ['match' => ['admin.general*', 'admin.rpc*', 'admin.server*', 'admin.security*', 'admin.auth-guard*'], 'items' => [
                            ['route' => 'admin.general', 'match' => 'admin.general*', 'icon' => 'bi-sliders', 'label' => __('messages.sidebar.general'), 'perm' => 'general.manage'],
                            ['route' => 'admin.server', 'match' => 'admin.server*', 'icon' => 'bi-hdd-network', 'label' => __('messages.sidebar.server'), 'perm' => 'server.manage'],
                            ['route' => 'admin.rpc', 'match' => 'admin.rpc*', 'icon' => 'bi-discord', 'label' => __('messages.sidebar.rpc'), 'perm' => 'rpc.manage'],
                            ['route' => 'admin.security', 'match' => 'admin.security*', 'icon' => 'bi-shield-lock', 'label' => __('messages.sidebar.global_maintenance'), 'perm' => 'security.manage'],
                            ['route' => 'admin.auth-guard', 'match' => 'admin.auth-guard*', 'icon' => 'bi-shield-check', 'label' => __('messages.sidebar.auth_guard'), 'perm' => 'auth_guard.manage'],
                        ]],
                        ['match' => ['admin.players*', 'admin.roles*'], 'items' => [
                            ['route' => 'admin.players', 'match' => 'admin.players*', 'icon' => 'bi-controller', 'label' => __('messages.sidebar.players'), 'perm' => 'players.manage'],
                            ['route' => 'admin.roles', 'match' => 'admin.roles*', 'icon' => 'bi-person-badge', 'label' => __('messages.sidebar.roles'), 'perm' => 'roles.manage'],
                        ]],
                        ['match' => ['admin.users*', 'admin.panel-roles*'], 'items' => [
                            ['route' => 'admin.users', 'match' => 'admin.users*', 'icon' => 'bi-people', 'label' => __('messages.sidebar.users'), 'perm' => 'users.manage'],
                            ['route' => 'admin.panel-roles', 'match' => 'admin.panel-roles*', 'icon' => 'bi-shield-check', 'label' => __('messages.sidebar.panel_roles'), 'perm' => 'panel_roles.manage'],
                        ]],
                        ['match' => ['admin.audit-logs*', 'admin.player-logs*'], 'items' => [
                            ['route' => 'admin.audit-logs', 'match' => 'admin.audit-logs*', 'icon' => 'bi-journal-text', 'label' => __('messages.sidebar.audit_logs'), 'perm' => 'audit_logs.view'],
                            ['route' => 'admin.player-logs', 'match' => 'admin.player-logs*', 'icon' => 'bi-bug', 'label' => __('messages.sidebar.player_logs'), 'perm' => 'player_logs.view'],
                        ]],
                        ['match' => ['admin.config*', 'admin.update*'], 'items' => [
                            ['route' => 'admin.config', 'match' => 'admin.config*', 'icon' => 'bi-gear', 'label' => __('messages.sidebar.config'), 'perm' => 'config.manage'],
                            ['route' => 'admin.update', 'match' => 'admin.update*', 'icon' => 'bi-cloud-arrow-up', 'label' => __('messages.sidebar.update'), 'perm' => 'updates.manage'],
                        ]],
                    ];
                    $activeSectionTabs = [];
                    foreach ($sectionTabGroups as $group) {
                        if (request()->routeIs(...$group['match'])) {
                            $activeSectionTabs = $group['items'];
                            break;
                        }
                    }
                @endphp

                <x-admin.section-tabs :items="$activeSectionTabs" />
                <x-admin.flash />
                @yield('content')
            </div>
        </main>

        <footer class="bg-body border-top py-3 mt-auto">
            <div class="container-fluid text-center text-body-secondary small">
                {{ __('messages.dashboard.copy_rights') }}
            </div>
        </footer>
    </div>
</div>

<script src="{{ parse_url(asset('assets/vendor/admin.js'), PHP_URL_PATH) ?: '/assets/vendor/admin.js' }}?v={{ $assetVersion }}"></script>
<script src="{{ parse_url(asset('vendor/file-manager/js/file-manager.js'), PHP_URL_PATH) ?: '/vendor/file-manager/js/file-manager.js' }}?v={{ $assetVersion }}"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="{{ parse_url(asset('assets/js/panel.js'), PHP_URL_PATH) ?: '/assets/js/panel.js' }}?v={{ $assetVersion }}"></script>
@stack('scripts')
@yield('scripts')
</body>
</html>
