@extends('layouts.admin')

@section('title', __('messages.ui_builder.title'))
@section('page-title', __('messages.ui_builder.title'))

@push('styles')
<link rel="stylesheet" href="{{ (parse_url(asset('assets/css/ui-builder.css'), PHP_URL_PATH) ?: '/assets/css/ui-builder.css') }}?v={{ rawurlencode(\App\Support\PanelVersion::current()) }}">
@endpush

@section('content')
@php
    $studioI18n = __('ui_builder');
    $previewManifestPath = public_path('assets/launcher-preview/manifest.json');
    $previewVer = \App\Support\PanelVersion::current();
    if (is_file($previewManifestPath)) {
        $pm = json_decode((string) file_get_contents($previewManifestPath), true);
        if (is_array($pm) && !empty($pm['version']) && is_string($pm['version'])) {
            $previewVer = $pm['version'];
        }
    }
    $builderConfig = [
        'layout' => $layout,
        'presets' => $presets,
        'allowedFonts' => $allowedFonts,
        'allowedIcons' => $allowedIcons,
        'authMode' => $authMode ?? 'azuriom',
        'locale' => app()->getLocale(),
        'previewUrl' => (parse_url(asset('assets/launcher-preview/index.html'), PHP_URL_PATH) ?: '/assets/launcher-preview/index.html') . '?v=' . rawurlencode($previewVer),
        'lucideIconsUrl' => (parse_url(asset('assets/launcher-preview/assets/js/utils/lucide-icons.js'), PHP_URL_PATH) ?: '/assets/launcher-preview/assets/js/utils/lucide-icons.js') . '?v=' . rawurlencode($previewVer),
        'i18n' => is_array($studioI18n) ? $studioI18n : [],
        'urls' => [
            'save' => route('admin.ui-builder.save', [], false),
            'reset' => route('admin.ui-builder.reset', [], false),
            'export' => route('admin.ui-builder.export', [], false),
            'import' => route('admin.ui-builder.import', [], false),
        ],
    ];
@endphp

<div id="cc-ui-builder-root" class="cc-builder">
    <div class="cc-builder-toolbar">
        <div class="cc-builder-toolbar-group">
            <span class="badge bg-primary-subtle text-primary-emphasis"><i class="bi bi-brush me-1"></i>{{ __('messages.ui_builder.studio_badge') }}</span>
            <input type="text" id="cc-preset-name" class="form-control form-control-sm" style="width: 210px;" placeholder="{{ __('messages.ui_builder.preset_name') }}">
            <button type="button" id="cc-undo-btn" class="btn btn-sm btn-outline-secondary" title="{{ __('ui_builder.toolbar.undo') }}" disabled><i class="bi bi-arrow-counterclockwise"></i></button>
            <button type="button" id="cc-redo-btn" class="btn btn-sm btn-outline-secondary" title="{{ __('ui_builder.toolbar.redo') }}" disabled><i class="bi bi-arrow-clockwise"></i></button>
        </div>
        <div class="cc-builder-toolbar-group">
            <a href="{{ route('admin.ui-builder.export') }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-download me-1"></i>{{ __('messages.ui_builder.export') }}</a>
            <label class="btn btn-sm btn-outline-secondary mb-0" style="cursor: pointer;">
                <i class="bi bi-upload me-1"></i>{{ __('messages.ui_builder.import') }}
                <input type="file" id="cc-import-input" accept=".json,application/json" class="d-none">
            </label>
            <button type="button" id="cc-reset-btn" class="btn btn-sm btn-outline-warning"><i class="bi bi-arrow-repeat me-1"></i>{{ __('messages.ui_builder.reset') }}</button>
            <button type="button" id="cc-save-btn" class="btn btn-sm btn-primary"><i class="bi bi-save me-1"></i>{{ __('messages.common.save') }}</button>
        </div>
    </div>

    <div class="cc-builder-workspace">
        <aside class="cc-builder-panel">
            <div class="cc-builder-panel-tabs">
                <button type="button" class="cc-builder-panel-tab active" data-left-tab="pages"><i class="bi bi-layers me-1"></i>{{ __('ui_builder.tabs.pages') }}</button>
                <button type="button" class="cc-builder-panel-tab" data-left-tab="add"><i class="bi bi-plus-square me-1"></i>{{ __('ui_builder.tabs.add') }}</button>
                <button type="button" class="cc-builder-panel-tab" data-left-tab="presets"><i class="bi bi-palette2 me-1"></i>{{ __('ui_builder.tabs.presets') }}</button>
            </div>
            <div class="cc-builder-panel-body" id="cc-left-body"></div>
        </aside>

        <section class="cc-builder-stage-wrap">
            <div class="cc-builder-stage-bar">
                <div class="d-flex align-items-center gap-2">
                    <strong id="cc-active-page-label">{{ __('ui_builder.screens.label_home') }}</strong>
                    <span id="cc-parity-badge" class="cc-parity-badge ok" style="display: none;"></span>
                    <span class="cc-builder-status" id="cc-builder-status">{{ __('messages.ui_builder.security_hint') }}</span>
                </div>
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <div class="btn-group btn-group-sm" role="group" aria-label="{{ __('ui_builder.labels.viewport') }}">
                        <button type="button" class="btn btn-outline-secondary" data-viewport="compact" title="980×552">980×552</button>
                        <button type="button" class="btn btn-outline-secondary active" data-viewport="desktop" title="1280×720">1280×720</button>
                        <button type="button" class="btn btn-outline-secondary" data-viewport="large" title="1920×1080">1920×1080</button>
                    </div>
                    <div class="form-check form-check-inline mb-0 small">
                        <input class="form-check-input" type="checkbox" id="cc-grid-toggle" checked>
                        <label class="form-check-label" for="cc-grid-toggle">{{ __('ui_builder.toolbar.grid') }}</label>
                    </div>
                    <div class="form-check form-check-inline mb-0 small">
                        <input class="form-check-input" type="checkbox" id="cc-snap-toggle" checked>
                        <label class="form-check-label" for="cc-snap-toggle">{{ __('ui_builder.toolbar.snap') }}</label>
                    </div>
                    <div class="form-check form-check-inline mb-0 small">
                        <input class="form-check-input" type="checkbox" id="cc-guides-toggle" checked>
                        <label class="form-check-label" for="cc-guides-toggle">{{ __('ui_builder.toolbar.guides') }}</label>
                    </div>
                </div>
            </div>
            <div class="cc-builder-viewport-outer">
                <div id="cc-canvas-frame" class="cc-canvas-frame show-grid">
                    <iframe id="cc-preview-iframe" class="cc-preview-iframe" title="{{ __('ui_builder.labels.preview_title') }}" sandbox="allow-scripts allow-same-origin"></iframe>
                    <div id="cc-canvas-overlay" class="cc-canvas-overlay"></div>
                    <div id="cc-canvas-sidebar-guide" class="cc-canvas-sidebar-guide"></div>
                    <div class="cc-canvas-grid"></div>
                    <div id="cc-canvas-surface" class="cc-canvas-surface"></div>
                </div>
            </div>
        </section>

        <aside class="cc-builder-panel">
            <div class="cc-builder-panel-tabs">
                <button type="button" class="cc-builder-panel-tab active" data-right-tab="element"><i class="bi bi-sliders me-1"></i>{{ __('ui_builder.tabs.element') }}</button>
                <button type="button" class="cc-builder-panel-tab" data-right-tab="theme"><i class="bi bi-droplet me-1"></i>{{ __('ui_builder.tabs.theme') }}</button>
                <button type="button" class="cc-builder-panel-tab" data-right-tab="texts"><i class="bi bi-translate me-1"></i>{{ __('ui_builder.tabs.texts') }}</button>
            </div>
            <div class="cc-builder-panel-body" id="cc-right-body"></div>
        </aside>
    </div>
</div>

<script type="application/json" id="cc-ui-builder-config">@json($builderConfig)</script>
@endsection

@push('scripts')
<script src="{{ (parse_url(asset('assets/js/ui-builder.js'), PHP_URL_PATH) ?: '/assets/js/ui-builder.js') }}?v={{ rawurlencode(\App\Support\PanelVersion::current()) }}"></script>
@endpush
