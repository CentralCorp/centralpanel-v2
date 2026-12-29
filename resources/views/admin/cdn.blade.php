@extends('layouts.admin')

@section('title', __('messages.cdn.title'))

@section('content')
<x-admin.page-header :title="__('messages.cdn.title')" icon="bi-cloud-check">
    <button type="button" class="btn btn-outline-primary btn-icon" id="cdnTestBtn" {{ !$cfg->isConfigured() ? 'disabled' : '' }}>
        <i class="bi bi-plug"></i>
        {{ __('messages.cdn.test_connection') }}
    </button>
</x-admin.page-header>

<div id="cdnFeedback" class="alert d-none mb-3" role="alert"></div>

<div class="row g-4">
    <div class="col-lg-5">
        <div class="card shadow-sm h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h2 class="h5 mb-0">{{ __('messages.cdn.config_title') }}</h2>
                @if($cfg->isActive())
                    <span class="badge text-bg-success">{{ __('messages.cdn.status_active') }}</span>
                @elseif($cfg->isConfigured())
                    <span class="badge text-bg-warning">{{ __('messages.cdn.status_disabled') }}</span>
                @else
                    <span class="badge text-bg-secondary">{{ __('messages.cdn.status_unconfigured') }}</span>
                @endif
            </div>
            <div class="card-body">
                <p class="small text-secondary mb-3">{{ __('messages.cdn.intro') }}</p>

                <form action="{{ route('admin.cdn.update') }}" method="POST">
                    @csrf

                    <div class="form-check form-switch mb-3">
                        <input class="form-check-input" type="checkbox" role="switch" id="cdn_enabled" name="enabled" value="1" {{ old('enabled', $cfg->enabled) ? 'checked' : '' }}>
                        <label class="form-check-label fw-semibold" for="cdn_enabled">{{ __('messages.cdn.enable_label') }}</label>
                    </div>

                    <div class="mb-3">
                        <label for="cdn_endpoint" class="form-label small">{{ __('messages.cdn.endpoint') }}</label>
                        <input type="url" class="form-control form-control-sm @error('endpoint') is-invalid @enderror"
                               id="cdn_endpoint" name="endpoint" value="{{ old('endpoint', $cfg->endpoint) }}"
                               placeholder="https://<account-id>.r2.cloudflarestorage.com">
                        @error('endpoint')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-7">
                            <label for="cdn_bucket" class="form-label small">{{ __('messages.cdn.bucket') }}</label>
                            <input type="text" class="form-control form-control-sm" id="cdn_bucket" name="bucket" value="{{ old('bucket', $cfg->bucket) }}" placeholder="centralcorp-launcher">
                        </div>
                        <div class="col-5">
                            <label for="cdn_region" class="form-label small">{{ __('messages.cdn.region') }}</label>
                            <input type="text" class="form-control form-control-sm" id="cdn_region" name="region" value="{{ old('region', $cfg->region ?: 'auto') }}" placeholder="auto">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="cdn_public_url" class="form-label small">{{ __('messages.cdn.public_url') }}</label>
                        <input type="url" class="form-control form-control-sm @error('public_url') is-invalid @enderror"
                               id="cdn_public_url" name="public_url" value="{{ old('public_url', $cfg->public_url) }}"
                               placeholder="https://cdn.example.com">
                        @error('public_url')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="mb-3">
                        <label for="cdn_prefix" class="form-label small">{{ __('messages.cdn.path_prefix') }}</label>
                        <input type="text" class="form-control form-control-sm" id="cdn_prefix" name="path_prefix" value="{{ old('path_prefix', $cfg->path_prefix) }}" placeholder="prod">
                    </div>

                    <div class="mb-3">
                        <label for="cdn_access_key" class="form-label small">{{ __('messages.cdn.access_key') }}</label>
                        <input type="password" class="form-control form-control-sm" id="cdn_access_key" name="access_key" autocomplete="off"
                               placeholder="{{ $cfg->access_key ? __('messages.cdn.secret_keep_empty') : '' }}">
                    </div>

                    <div class="mb-3">
                        <label for="cdn_secret_key" class="form-label small">{{ __('messages.cdn.secret_key') }}</label>
                        <input type="password" class="form-control form-control-sm" id="cdn_secret_key" name="secret_key" autocomplete="off"
                               placeholder="{{ $cfg->secret_key ? __('messages.cdn.secret_keep_empty') : '' }}">
                    </div>

                    <div class="mb-3">
                        <label for="cdn_sync_mode" class="form-label small">{{ __('messages.cdn.sync_mode') }}</label>
                        <select class="form-select form-select-sm" id="cdn_sync_mode" name="sync_mode">
                            <option value="packages_and_files" {{ old('sync_mode', $cfg->sync_mode) === 'packages_and_files' ? 'selected' : '' }}>{{ __('messages.cdn.sync_mode_both') }}</option>
                            <option value="packages_only" {{ old('sync_mode', $cfg->sync_mode) === 'packages_only' ? 'selected' : '' }}>{{ __('messages.cdn.sync_mode_packages') }}</option>
                        </select>
                    </div>

                    <div class="form-check form-switch mb-2">
                        <input class="form-check-input" type="checkbox" role="switch" id="cdn_fallback" name="fallback_to_origin" value="1" {{ old('fallback_to_origin', $cfg->fallback_to_origin) ? 'checked' : '' }}>
                        <label class="form-check-label small" for="cdn_fallback">{{ __('messages.cdn.fallback_label') }}</label>
                    </div>

                    <div class="form-check form-switch mb-3">
                        <input class="form-check-input" type="checkbox" role="switch" id="cdn_path_style" name="use_path_style_endpoint" value="1" {{ old('use_path_style_endpoint', $cfg->use_path_style_endpoint) ? 'checked' : '' }}>
                        <label class="form-check-label small" for="cdn_path_style">{{ __('messages.cdn.path_style_label') }}</label>
                    </div>

                    <button type="submit" class="btn btn-primary btn-icon w-100">
                        <i class="bi bi-save"></i>
                        {{ __('messages.common.save') }}
                    </button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card shadow-sm mb-3">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h2 class="h5 mb-0">{{ __('messages.cdn.sync_title') }}</h2>
                @if($cfg->last_synced_at)
                    <span class="small text-secondary">{{ __('messages.cdn.last_sync') }}: {{ $cfg->last_synced_at->format('Y-m-d H:i') }}</span>
                @endif
            </div>
            <div class="card-body">
                <div id="cdnProgressBox" class="d-none mb-3">
                    <div class="d-flex justify-content-between small mb-1">
                        <span id="cdnProgressLabel">...</span>
                        <span id="cdnProgressPct">0%</span>
                    </div>
                    <div class="progress" style="height: 10px;">
                        <div class="progress-bar progress-bar-striped progress-bar-animated" id="cdnProgressBar" style="width: 0%;"></div>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead>
                            <tr>
                                <th>{{ __('messages.cdn.col_instance') }}</th>
                                <th>{{ __('messages.cdn.col_synced') }}</th>
                                <th>{{ __('messages.cdn.col_pending') }}</th>
                                <th>{{ __('messages.cdn.col_orphans') }}</th>
                                <th class="text-end">{{ __('messages.common.actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($instances as $inst)
                                @php $sum = $summaries[$inst->id] ?? ['local' => 0, 'synced' => 0, 'pending' => 0, 'orphans' => 0, 'synced_bytes' => 0]; @endphp
                                <tr>
                                    <td>
                                        <div class="fw-semibold">{{ $inst->name }}</div>
                                        <div class="small text-secondary font-monospace">{{ $inst->slug }} ({{ number_format($sum['synced_bytes'] / 1048576, 1) }} MB)</div>
                                    </td>
                                    <td><span class="badge text-bg-success">{{ $sum['synced'] }} / {{ $sum['local'] }}</span></td>
                                    <td>
                                        @if($sum['pending'] > 0)
                                            <span class="badge text-bg-warning">{{ $sum['pending'] }}</span>
                                        @else
                                            <span class="badge text-bg-secondary">0</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($sum['orphans'] > 0)
                                            <span class="badge text-bg-danger">{{ $sum['orphans'] }}</span>
                                        @else
                                            <span class="badge text-bg-secondary">0</span>
                                        @endif
                                    </td>
                                    <td class="text-end text-nowrap">
                                        <button type="button" class="btn btn-sm btn-primary btn-cdn-sync"
                                                data-prepare="{{ route('admin.cdn.prepare', $inst->id, false) }}"
                                                data-upload="{{ route('admin.cdn.upload-batch', $inst->id, false) }}"
                                                data-name="{{ $inst->name }}"
                                                {{ !$cfg->isConfigured() ? 'disabled' : '' }}>
                                            <i class="bi bi-cloud-upload"></i> {{ __('messages.cdn.sync_btn') }}
                                        </button>
                                        <button type="button" class="btn btn-sm btn-outline-danger btn-cdn-prune"
                                                data-prune="{{ route('admin.cdn.prune', $inst->id, false) }}"
                                                data-prepare="{{ route('admin.cdn.prepare', $inst->id, false) }}"
                                                data-name="{{ $inst->name }}"
                                                {{ !$cfg->isConfigured() || $sum['orphans'] === 0 ? 'disabled' : '' }}>
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="card shadow-sm">
            <div class="card-header"><h3 class="h6 mb-0">{{ __('messages.cdn.cron_hint_title') }}</h3></div>
            <div class="card-body">
                <p class="small text-secondary mb-2">{{ __('messages.cdn.cron_hint_desc') }}</p>
                <pre class="bg-body-tertiary border rounded p-2 small mb-0"><code>php {{ base_path('artisan') }} cdn:sync --prune</code></pre>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(() => {
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const feedback = document.getElementById('cdnFeedback');
    const progBox = document.getElementById('cdnProgressBox');
    const progBar = document.getElementById('cdnProgressBar');
    const progLabel = document.getElementById('cdnProgressLabel');
    const progPct = document.getElementById('cdnProgressPct');

    function showMsg(type, msg) {
        feedback.className = `alert alert-${type} mb-3`;
        feedback.textContent = msg;
    }

    const testBtn = document.getElementById('cdnTestBtn');
    if (testBtn) {
        testBtn.addEventListener('click', async () => {
            testBtn.disabled = true;
            try {
                const res = await fetch(@json(route('admin.cdn.test', [], false)), {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                });
                const data = await res.json();
                showMsg(res.ok && data.status === 'ok' ? 'success' : 'danger', data.message || @json(__('messages.cdn.js_error')));
            } catch (e) {
                showMsg('danger', String(e));
            } finally {
                testBtn.disabled = false;
            }
        });
    }

    document.querySelectorAll('.btn-cdn-sync').forEach((btn) => {
        btn.addEventListener('click', async () => {
            btn.disabled = true;
            progBox.classList.remove('d-none');
            progBar.style.width = '0%';
            progPct.textContent = '0%';
            progLabel.textContent = `${btn.dataset.name}: ${@json(__('messages.cdn.js_preparing'))}`;
            try {
                const prepRes = await fetch(btn.dataset.prepare, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                });
                const prep = await prepRes.json();
                if (!prepRes.ok || prep.status !== 'ok') throw new Error(prep.message || @json(__('messages.cdn.js_prepare_failed')));

                const items = prep.plan.to_upload || [];
                if (!items.length) {
                    progBar.style.width = '100%';
                    progPct.textContent = '100%';
                    progLabel.textContent = @json(__('messages.cdn.already_synced'));
                    showMsg('success', @json(__('messages.cdn.already_synced')));
                    btn.disabled = false;
                    return;
                }

                const batchSize = 15;
                let done = 0;
                const errors = [];
                for (let i = 0; i < items.length; i += batchSize) {
                    const chunk = items.slice(i, i + batchSize).map((x) => ({ kind: x.kind, relative_path: x.relative_path }));
                    const upRes = await fetch(btn.dataset.upload, {
                        method: 'POST',
                        headers: { 'X-CSRF-TOKEN': csrf, 'Content-Type': 'application/json', 'Accept': 'application/json' },
                        body: JSON.stringify({ items: chunk }),
                    });
                    const up = await upRes.json();
                    if (!upRes.ok) throw new Error(up.message || @json(__('messages.cdn.js_upload_failed')));
                    if (Array.isArray(up.errors)) errors.push(...up.errors);
                    done += chunk.length;
                    const pct = Math.min(100, Math.round((done / items.length) * 100));
                    progBar.style.width = `${pct}%`;
                    progPct.textContent = `${pct}%`;
                    progLabel.textContent = `${btn.dataset.name}: ${done}/${items.length}`;
                }

                if (errors.length) {
                    showMsg('warning', errors.slice(0, 5).join(' | '));
                } else {
                    showMsg('success', @json(__('messages.cdn.sync_complete')));
                    setTimeout(() => window.location.reload(), 600);
                }
            } catch (e) {
                showMsg('danger', String(e.message || e));
            } finally {
                btn.disabled = false;
            }
        });
    });

    document.querySelectorAll('.btn-cdn-prune').forEach((btn) => {
        btn.addEventListener('click', async () => {
            btn.disabled = true;
            progBox.classList.remove('d-none');
            progBar.style.width = '0%';
            progPct.textContent = '0%';
            progLabel.textContent = `${btn.dataset.name}: ${@json(__('messages.cdn.js_pruning'))}`;
            try {
                const prepRes = await fetch(btn.dataset.prepare, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                });
                const prep = await prepRes.json();
                if (!prepRes.ok || prep.status !== 'ok') throw new Error(prep.message || @json(__('messages.cdn.js_prepare_failed')));

                const orphans = (prep.plan.to_delete || []).map((x) => x.id);
                if (!orphans.length) {
                    progBar.style.width = '100%';
                    progPct.textContent = '100%';
                    showMsg('success', @json(__('messages.cdn.already_synced')));
                    return;
                }

                const batchSize = 15;
                let done = 0;
                let deletedTotal = 0;
                const errors = [];
                for (let i = 0; i < orphans.length; i += batchSize) {
                    const ids = orphans.slice(i, i + batchSize);
                    const res = await fetch(btn.dataset.prune, {
                        method: 'POST',
                        headers: { 'X-CSRF-TOKEN': csrf, 'Content-Type': 'application/json', 'Accept': 'application/json' },
                        body: JSON.stringify({ ids }),
                    });
                    const data = await res.json();
                    if (!res.ok) throw new Error(data.message || @json(__('messages.cdn.js_prune_failed')));
                    deletedTotal += Number(data.deleted || 0);
                    if (Array.isArray(data.errors)) errors.push(...data.errors);
                    done += ids.length;
                    const pct = Math.min(100, Math.round((done / orphans.length) * 100));
                    progBar.style.width = `${pct}%`;
                    progPct.textContent = `${pct}%`;
                    progLabel.textContent = `${btn.dataset.name}: ${done}/${orphans.length}`;
                }

                if (errors.length) {
                    showMsg('warning', errors.slice(0, 5).join(' | '));
                } else {
                    showMsg('success', String(@json(__('messages.cdn.prune_complete'))).replace(':count', String(deletedTotal)));
                    setTimeout(() => window.location.reload(), 600);
                }
            } catch (e) {
                showMsg('danger', String(e.message || e));
            } finally {
                btn.disabled = false;
            }
        });
    });
})();
</script>
@endpush
