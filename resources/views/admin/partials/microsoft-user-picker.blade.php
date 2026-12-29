@php
    $msPickerInputId = $inputId ?? 'maintenance_bypass_users_text';
    $msPickerPlayers = $microsoftPlayers ?? collect();
    $msPickerCurrent = array_map(static fn ($v) => strtolower(trim((string) $v)), $currentUsers ?? []);
@endphp

<div class="border rounded p-2 mb-2 bg-body-tertiary" data-ms-user-picker="{{ $msPickerInputId }}">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
        <span class="small fw-semibold text-muted">
            <i class="bi bi-controller me-1"></i>{{ __('messages.whitelist.microsoft_players_section') }}
        </span>
        @if($msPickerPlayers->isNotEmpty())
            <input type="search" class="form-control form-control-sm js-ms-user-search" style="max-width: 240px;"
                   placeholder="{{ __('messages.whitelist.filter_users') }}">
        @endif
    </div>

    @if($msPickerPlayers->isEmpty())
        <p class="small text-muted mb-0">{{ __('messages.whitelist.no_microsoft_players') }}</p>
    @else
        <div class="row g-1 js-ms-user-list" style="max-height: 150px; overflow-y: auto;">
            @foreach($msPickerPlayers as $msPlayer)
                @php
                    $isChecked = in_array(strtolower((string) $msPlayer->username), $msPickerCurrent, true);
                    $msCheckboxId = $msPickerInputId . '_ms_' . $msPlayer->id;
                @endphp
                <div class="col-sm-6 col-md-4 col-xl-3 js-ms-user-item" data-username="{{ strtolower($msPlayer->username) }}">
                    <div class="form-check mb-0">
                        <input class="form-check-input js-ms-user-checkbox" type="checkbox"
                               id="{{ $msCheckboxId }}" value="{{ $msPlayer->username }}"
                               {{ $isChecked ? 'checked' : '' }}>
                        <label class="form-check-label small text-truncate d-inline-flex align-items-center gap-1" for="{{ $msCheckboxId }}">
                            <span>{{ $msPlayer->username }}</span>
                            @if($msPlayer->role)
                                <span class="badge" style="background-color: {{ $msPlayer->role->color }}; font-size: 0.65rem;">{{ $msPlayer->role->name }}</span>
                            @endif
                        </label>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>

@once
    @push('scripts')
    <script>
    document.addEventListener('DOMContentLoaded', () => {
        function parseList(raw) {
            return String(raw || '')
                .split(/[,;\r\n]+/)
                .map(s => s.trim())
                .filter((v, i, a) => v !== '' && a.indexOf(v) === i);
        }

        document.querySelectorAll('[data-ms-user-picker]').forEach((picker) => {
            const input = document.getElementById(picker.getAttribute('data-ms-user-picker'));
            if (!input) return;

            const searchInput = picker.querySelector('.js-ms-user-search');
            const checkboxes = Array.from(picker.querySelectorAll('.js-ms-user-checkbox'));
            const items = Array.from(picker.querySelectorAll('.js-ms-user-item'));

            function syncCheckboxes() {
                const selected = new Set(parseList(input.value).map(v => v.toLowerCase()));
                checkboxes.forEach((cb) => {
                    cb.checked = selected.has((cb.value || '').toLowerCase());
                });
            }

            checkboxes.forEach((cb) => {
                cb.addEventListener('change', () => {
                    const list = parseList(input.value);
                    const idx = list.findIndex(v => v.toLowerCase() === cb.value.toLowerCase());
                    if (cb.checked && idx < 0) {
                        list.push(cb.value);
                    } else if (!cb.checked && idx >= 0) {
                        list.splice(idx, 1);
                    }
                    input.value = list.join(', ');
                    input.dispatchEvent(new Event('input'));
                });
            });

            input.addEventListener('input', syncCheckboxes);

            if (searchInput) {
                searchInput.addEventListener('input', () => {
                    const q = searchInput.value.trim().toLowerCase();
                    items.forEach((item) => {
                        const uname = item.getAttribute('data-username') || '';
                        item.classList.toggle('d-none', q !== '' && !uname.includes(q));
                    });
                });
            }

            syncCheckboxes();
        });
    });
    </script>
    @endpush
@endonce
