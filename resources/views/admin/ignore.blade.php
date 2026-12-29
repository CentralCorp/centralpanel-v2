@extends('layouts.admin')

@section('title', __('messages.ignore.title'))
@section('page-title', __('messages.ignore.title'))

@section('content')
@if(isset($activeInstance))
    <div class="alert alert-info mb-3">
        <i class="bi bi-layers me-2"></i>
        {{ __('messages.ignore.active_instance_hint', ['name' => $activeInstance->name]) }}
    </div>
@endif

<div class="row g-4">
    <div class="col-12 col-xl-7">
        <div class="card shadow-sm h-100">
            <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                <h2 class="h5 mb-0">
                    <i class="bi bi-folder2-open me-2"></i>{{ __('messages.ignore.browser_title') }}
                </h2>
                <div class="d-flex align-items-center gap-2">
                    <select class="form-select form-select-sm w-auto" id="browserScope" aria-label="{{ __('messages.ignore.scope_label') }}">
                        <option value="instance">{{ __('messages.ignore.scope_instance', ['name' => $activeInstance->name ?? 'Default']) }}</option>
                        <option value="global">{{ __('messages.ignore.scope_global') }}</option>
                    </select>
                    <button type="button" class="btn btn-outline-secondary btn-sm btn-icon" id="ignoreBrowserUp" disabled>
                        <i class="bi bi-arrow-up"></i>
                        <span>{{ __('messages.ignore.up_folder') }}</span>
                    </button>
                </div>
            </div>
            <div class="card-body">
                <nav aria-label="breadcrumb" class="mb-3">
                    <ol class="breadcrumb mb-0 small" id="ignoreBreadcrumb"></ol>
                </nav>

                <div id="ignoreBrowserAlert" class="alert alert-danger d-none py-2 small" role="alert"></div>

                <div id="ignoreBrowserLoading" class="text-center py-4 d-none">
                    <div class="spinner-border spinner-border-sm text-primary" role="status"></div>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0" id="ignoreBrowserTable">
                        <tbody id="ignoreBrowserBody"></tbody>
                    </table>
                </div>

                <div id="ignoreBrowserEmpty" class="empty-state d-none py-4">
                    <i class="bi bi-folder-x"></i>
                    <span>{{ __('messages.ignore.browser_empty') }}</span>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12 col-xl-5 d-flex flex-column gap-4">
        <div class="card shadow-sm">
            <div class="card-header">
                <h2 class="h5 mb-0">{{ __('messages.ignore.add_header') }}</h2>
            </div>
            <div class="card-body">
                <form action="{{ route('admin.ignore.store') }}" method="POST">
                    @csrf
                    <div class="mb-3">
                        <label for="scope" class="form-label">{{ __('messages.ignore.scope_label') }}</label>
                        <select class="form-select" id="scope" name="scope">
                            <option value="instance">{{ __('messages.ignore.scope_instance', ['name' => $activeInstance->name ?? 'Default']) }}</option>
                            <option value="global">{{ __('messages.ignore.scope_global') }}</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="ignored_folders" class="form-label">{{ __('messages.ignore.paths_label') }}</label>
                        <input type="text" class="form-control" id="ignored_folders" name="ignored_folders" placeholder="{{ __('messages.ignore.paths_placeholder') }}">
                        <div class="form-text">{{ __('messages.ignore.paths_hint') }}</div>
                    </div>
                    <button type="submit" class="btn btn-primary btn-icon">
                        <i class="bi bi-plus-circle"></i>
                        {{ __('messages.common.save') }}
                    </button>
                </form>
            </div>
        </div>

        <div class="card shadow-sm flex-grow-1">
            <div class="card-header">
                <h2 class="h5 mb-0">{{ __('messages.ignore.current_header') }}</h2>
            </div>
            <div class="card-body">
                <div id="ignoredListEmpty" class="empty-state {{ $folders->isEmpty() ? '' : 'd-none' }}">
                    <i class="bi bi-folder-x"></i>
                    <span>{{ __('messages.ignore.none_ignored') }}</span>
                </div>
                <div id="ignoredListContainer" class="panel-list {{ $folders->isEmpty() ? 'd-none' : '' }}">
                    @foreach($folders as $folder)
                        <div class="panel-list-item" data-ignore-id="{{ $folder->id }}">
                            <div class="d-flex align-items-center gap-2 min-w-0">
                                <span class="text-break font-monospace">{{ $folder->folder_name }}</span>
                                @if($folder->instance_id === null)
                                    <span class="badge text-bg-primary">{{ __('messages.ignore.global_badge') }}</span>
                                @else
                                    <span class="badge text-bg-secondary">{{ __('messages.ignore.instance_badge') }}</span>
                                @endif
                            </div>
                            <form action="{{ route('admin.ignore.destroyFolder', $folder->id) }}" method="POST" class="flex-shrink-0">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-outline-danger btn-sm btn-icon" data-confirm="{{ __('messages.common.confirm_delete') }}">
                                    <i class="bi bi-trash"></i>
                                    {{ __('messages.common.delete') }}
                                </button>
                            </form>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(() => {
    const browseUrl = @json(route('admin.ignore.browse', [], false));
    const storeUrl = @json(route('admin.ignore.store', [], false));
    const destroyUrlTemplate = @json(route('admin.ignore.destroyFolder', ['id' => '__ID__'], false));
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';

    const i18n = {
        root: @json(__('messages.ignore.root_folder')),
        select: @json(__('messages.ignore.select_btn')),
        unselect: @json(__('messages.ignore.unselect_btn')),
        ignoredBadge: @json(__('messages.ignore.selected_badge')),
        loadFailed: @json(__('messages.ignore.browser_load_failed')),
        globalBadge: @json(__('messages.ignore.global_badge')),
        instanceBadge: @json(__('messages.ignore.instance_badge')),
        deleteBtn: @json(__('messages.common.delete')),
        confirmDelete: @json(__('messages.common.confirm_delete')),
    };

    const breadcrumbEl = document.getElementById('ignoreBreadcrumb');
    const upBtn = document.getElementById('ignoreBrowserUp');
    const scopeSelect = document.getElementById('browserScope');
    const alertEl = document.getElementById('ignoreBrowserAlert');
    const loadingEl = document.getElementById('ignoreBrowserLoading');
    const tbodyEl = document.getElementById('ignoreBrowserBody');
    const emptyEl = document.getElementById('ignoreBrowserEmpty');
    const listContainerEl = document.getElementById('ignoredListContainer');
    const listEmptyEl = document.getElementById('ignoredListEmpty');

    let currentPath = '';
    let parentPath = null;

    function showError(msg) {
        alertEl.textContent = msg || i18n.loadFailed;
        alertEl.classList.remove('d-none');
    }

    function clearError() {
        alertEl.classList.add('d-none');
        alertEl.textContent = '';
    }

    function formatBytes(bytes) {
        if (bytes === null || bytes === undefined) return '';
        if (bytes < 1024) return bytes + ' B';
        if (bytes < 1024 * 1024) return (bytes / 1024).toFixed(1) + ' KB';
        return (bytes / (1024 * 1024)).toFixed(1) + ' MB';
    }

    function renderBreadcrumb(path) {
        breadcrumbEl.innerHTML = '';

        const rootLi = document.createElement('li');
        rootLi.className = 'breadcrumb-item' + (!path ? ' active' : '');
        if (!path) {
            rootLi.textContent = i18n.root;
        } else {
            const a = document.createElement('a');
            a.href = '#';
            a.textContent = i18n.root;
            a.addEventListener('click', (e) => {
                e.preventDefault();
                loadFolder('');
            });
            rootLi.appendChild(a);
        }
        breadcrumbEl.appendChild(rootLi);

        if (!path) return;
        const parts = path.split('/').filter(Boolean);
        let acc = '';
        parts.forEach((part, idx) => {
            acc = acc ? acc + '/' + part : part;
            const li = document.createElement('li');
            const isLast = idx === parts.length - 1;
            li.className = 'breadcrumb-item' + (isLast ? ' active' : '');
            if (isLast) {
                li.textContent = part;
            } else {
                const target = acc;
                const a = document.createElement('a');
                a.href = '#';
                a.textContent = part;
                a.addEventListener('click', (e) => {
                    e.preventDefault();
                    loadFolder(target);
                });
                li.appendChild(a);
            }
            breadcrumbEl.appendChild(li);
        });
    }

    function syncIgnoredListVisibility() {
        const hasItems = listContainerEl.children.length > 0;
        listContainerEl.classList.toggle('d-none', !hasItems);
        listEmptyEl.classList.toggle('d-none', hasItems);
    }

    function appendIgnoredListItem(item) {
        if (listContainerEl.querySelector(`[data-ignore-id="${item.id}"]`)) return;

        const row = document.createElement('div');
        row.className = 'panel-list-item';
        row.dataset.ignoreId = String(item.id);

        const left = document.createElement('div');
        left.className = 'd-flex align-items-center gap-2 min-w-0';

        const nameSpan = document.createElement('span');
        nameSpan.className = 'text-break font-monospace';
        nameSpan.textContent = item.folder_name;

        const badge = document.createElement('span');
        badge.className = 'badge ' + (item.scope === 'global' ? 'text-bg-primary' : 'text-bg-secondary');
        badge.textContent = item.scope === 'global' ? i18n.globalBadge : i18n.instanceBadge;

        left.appendChild(nameSpan);
        left.appendChild(badge);

        const form = document.createElement('form');
        form.method = 'POST';
        form.action = destroyUrlTemplate.replace('__ID__', String(item.id));
        form.className = 'flex-shrink-0';

        const tokenInput = document.createElement('input');
        tokenInput.type = 'hidden';
        tokenInput.name = '_token';
        tokenInput.value = csrfToken;

        const methodInput = document.createElement('input');
        methodInput.type = 'hidden';
        methodInput.name = '_method';
        methodInput.value = 'DELETE';

        const btn = document.createElement('button');
        btn.type = 'submit';
        btn.className = 'btn btn-outline-danger btn-sm btn-icon';
        btn.dataset.confirm = i18n.confirmDelete;
        btn.innerHTML = '<i class="bi bi-trash"></i> ';
        btn.appendChild(document.createTextNode(i18n.deleteBtn));

        form.appendChild(tokenInput);
        form.appendChild(methodInput);
        form.appendChild(btn);

        row.appendChild(left);
        row.appendChild(form);
        listContainerEl.appendChild(row);
        syncIgnoredListVisibility();
    }

    function removeIgnoredListItem(id) {
        const el = listContainerEl.querySelector(`[data-ignore-id="${id}"]`);
        if (el) el.remove();
        syncIgnoredListVisibility();
    }

    async function toggleEntry(entry, btn) {
        clearError();
        btn.disabled = true;

        try {
            if (entry.ignored && entry.ignore_id) {
                const res = await fetch(destroyUrlTemplate.replace('__ID__', String(entry.ignore_id)), {
                    method: 'DELETE',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                });
                if (!res.ok) {
                    const data = await res.json().catch(() => ({}));
                    throw new Error(data.message || i18n.loadFailed);
                }
                removeIgnoredListItem(entry.ignore_id);
                entry.ignored = false;
                entry.ignore_id = null;
                entry.ignore_scope = null;
            } else {
                const res = await fetch(storeUrl, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                    body: JSON.stringify({
                        ignored_folders: entry.path,
                        scope: scopeSelect ? scopeSelect.value : 'instance',
                    }),
                });
                const data = await res.json().catch(() => ({}));
                if (!res.ok) {
                    throw new Error(data.message || i18n.loadFailed);
                }
                const created = Array.isArray(data.items) && data.items[0] ? data.items[0] : null;
                if (created) {
                    appendIgnoredListItem(created);
                    entry.ignored = true;
                    entry.ignore_id = created.id;
                    entry.ignore_scope = created.scope;
                }
            }
            updateRowButton(btn, entry);
        } catch (err) {
            showError(err.message);
        } finally {
            btn.disabled = false;
        }
    }

    function updateRowButton(btn, entry) {
        const row = btn.closest('tr');
        const badgeEl = row?.querySelector('.js-ignored-badge');
        if (entry.ignored) {
            btn.className = 'btn btn-outline-danger btn-sm btn-icon';
            btn.innerHTML = '<i class="bi bi-x-circle"></i> ';
            btn.appendChild(document.createTextNode(i18n.unselect));
            if (badgeEl) badgeEl.classList.remove('d-none');
        } else {
            btn.className = 'btn btn-outline-primary btn-sm btn-icon';
            btn.innerHTML = '<i class="bi bi-check2-circle"></i> ';
            btn.appendChild(document.createTextNode(i18n.select));
            if (badgeEl) badgeEl.classList.add('d-none');
        }
    }

    async function loadFolder(path) {
        clearError();
        loadingEl.classList.remove('d-none');
        emptyEl.classList.add('d-none');
        tbodyEl.innerHTML = '';

        try {
            const url = new URL(browseUrl, window.location.origin);
            if (path) url.searchParams.set('path', path);

            const res = await fetch(url.toString(), {
                headers: { 'Accept': 'application/json' },
            });
            const data = await res.json().catch(() => ({}));
            if (!res.ok) {
                throw new Error(data.message || i18n.loadFailed);
            }

            currentPath = data.path || '';
            parentPath = data.parent;
            upBtn.disabled = parentPath === null || parentPath === undefined;
            renderBreadcrumb(currentPath);

            const entries = Array.isArray(data.entries) ? data.entries : [];
            if (entries.length === 0) {
                emptyEl.classList.remove('d-none');
                return;
            }

            entries.forEach((entry) => {
                const tr = document.createElement('tr');

                const tdName = document.createElement('td');
                const wrap = document.createElement('div');
                wrap.className = 'd-flex align-items-center gap-2';

                const icon = document.createElement('i');
                icon.className = entry.type === 'dir'
                    ? 'bi bi-folder-fill text-warning'
                    : 'bi bi-file-earmark text-body-secondary';
                wrap.appendChild(icon);

                if (entry.type === 'dir') {
                    const link = document.createElement('button');
                    link.type = 'button';
                    link.className = 'btn btn-link p-0 text-decoration-none text-start fw-medium';
                    link.textContent = entry.name;
                    link.addEventListener('click', () => loadFolder(entry.path));
                    wrap.appendChild(link);
                } else {
                    const span = document.createElement('span');
                    span.className = 'text-break';
                    span.textContent = entry.name;
                    wrap.appendChild(span);
                }

                const badge = document.createElement('span');
                badge.className = 'badge text-bg-secondary js-ignored-badge' + (entry.ignored ? '' : ' d-none');
                badge.textContent = i18n.ignoredBadge;
                wrap.appendChild(badge);

                tdName.appendChild(wrap);

                const tdSize = document.createElement('td');
                tdSize.className = 'text-end text-body-secondary small text-nowrap';
                tdSize.textContent = entry.type === 'file' ? formatBytes(entry.size) : '';

                const tdAction = document.createElement('td');
                tdAction.className = 'text-end text-nowrap';
                const btn = document.createElement('button');
                btn.type = 'button';
                tdAction.appendChild(btn);

                tr.appendChild(tdName);
                tr.appendChild(tdSize);
                tr.appendChild(tdAction);
                tbodyEl.appendChild(tr);

                updateRowButton(btn, entry);
                btn.addEventListener('click', () => toggleEntry(entry, btn));
            });
        } catch (err) {
            showError(err.message);
        } finally {
            loadingEl.classList.add('d-none');
        }
    }

    upBtn.addEventListener('click', () => {
        if (parentPath !== null && parentPath !== undefined) {
            loadFolder(parentPath);
        }
    });

    loadFolder('');
})();
</script>
@endpush
