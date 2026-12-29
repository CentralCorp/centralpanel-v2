@php
    $pickerInputId = $inputId ?? 'maintenance_bypass_users_text';
@endphp

@if (!empty($hasAzuriomApi))
    <div class="border rounded p-2 mb-2 bg-body-tertiary" data-az-api-user-picker="{{ $pickerInputId }}">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
            <button type="button" class="btn btn-sm btn-outline-primary js-az-api-load-btn">
                <i class="bi bi-arrow-clockwise me-1"></i>{{ __('messages.common.refresh_list') }}
            </button>
            <input type="search" class="form-control form-control-sm js-az-api-search" style="max-width: 240px;"
                   placeholder="{{ __('messages.whitelist.filter_users') }}" disabled>
        </div>
        <div class="d-flex flex-wrap gap-1 js-az-api-list" style="max-height: 140px; overflow-y: auto;">
            <span class="small text-muted">{{ __('messages.whitelist.click_refresh') }}</span>
        </div>
    </div>

    @once
        @push('scripts')
        <script>
        document.addEventListener('DOMContentLoaded', () => {
            const fetchUrl = @json(route('admin.whitelist.fetchUsers', [], false));
            const loadingText = @json(__('messages.common.loading'));
            const errorText = @json(__('messages.common.error'));
            const emptyText = @json(__('messages.whitelist.no_users_available'));

            function parseList(raw) {
                return String(raw || '')
                    .split(/[,;\r\n]+/)
                    .map(s => s.trim())
                    .filter((v, i, a) => v !== '' && a.indexOf(v) === i);
            }

            document.querySelectorAll('[data-az-api-user-picker]').forEach((picker) => {
                const input = document.getElementById(picker.getAttribute('data-az-api-user-picker'));
                if (!input) return;

                const loadBtn = picker.querySelector('.js-az-api-load-btn');
                const searchInput = picker.querySelector('.js-az-api-search');
                const listEl = picker.querySelector('.js-az-api-list');
                let loadedUsers = [];

                function syncChips() {
                    const selected = new Set(parseList(input.value).map(v => v.toLowerCase()));
                    listEl.querySelectorAll('.js-az-api-chip').forEach((chip) => {
                        const active = selected.has((chip.dataset.username || '').toLowerCase());
                        chip.classList.toggle('btn-primary', active);
                        chip.classList.toggle('btn-outline-secondary', !active);
                    });
                }

                function render(users) {
                    if (!users.length) {
                        listEl.innerHTML = `<span class="small text-muted">${emptyText}</span>`;
                        return;
                    }
                    listEl.innerHTML = '';
                    users.forEach((u) => {
                        const btn = document.createElement('button');
                        btn.type = 'button';
                        btn.className = 'btn btn-sm py-0 px-2 btn-outline-secondary js-az-api-chip';
                        btn.dataset.username = u.name;
                        btn.textContent = u.name;
                        btn.addEventListener('click', () => {
                            const list = parseList(input.value);
                            const idx = list.findIndex(v => v.toLowerCase() === u.name.toLowerCase());
                            if (idx >= 0) list.splice(idx, 1);
                            else list.push(u.name);
                            input.value = list.join(', ');
                            syncChips();
                        });
                        listEl.appendChild(btn);
                    });
                    syncChips();
                }

                loadBtn.addEventListener('click', async () => {
                    loadBtn.disabled = true;
                    listEl.innerHTML = `<span class="small text-muted">${loadingText}</span>`;
                    try {
                        const res = await fetch(fetchUrl);
                        if (!res.ok) throw new Error('HTTP ' + res.status);
                        loadedUsers = await res.json();
                        searchInput.disabled = false;
                        render(loadedUsers);
                    } catch (e) {
                        listEl.innerHTML = `<span class="small text-danger">${errorText}</span>`;
                    } finally {
                        loadBtn.disabled = false;
                    }
                });

                searchInput.addEventListener('input', () => {
                    const q = searchInput.value.trim().toLowerCase();
                    render(loadedUsers.filter(u => u.name.toLowerCase().includes(q)));
                });

                input.addEventListener('input', syncChips);
            });
        });
        </script>
        @endpush
    @endonce
@endif
