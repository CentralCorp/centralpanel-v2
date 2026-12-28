@php
    $currentLocale = strtolower(app()->getLocale());
    $localeNames = config('app.locale_names', [
        'en' => 'English',
        'fr' => 'Français',
        'es' => 'Español',
        'de' => 'Deutsch',
        'ru' => 'Русский',
    ]);
    $dropdownId = $id ?? 'langDropdown';
@endphp
<div class="dropdown {{ $wrapperClass ?? '' }}">
    <button class="btn btn-outline-secondary btn-sm dropdown-toggle btn-icon" type="button" id="{{ $dropdownId }}" data-bs-toggle="dropdown" aria-expanded="false" aria-label="{{ __('messages.navbar.language') }}">
        <i class="bi bi-translate"></i>
        {{ strtoupper($currentLocale) }}
    </button>
    <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="{{ $dropdownId }}">
        @foreach($localeNames as $code => $label)
            <li>
                <a class="dropdown-item {{ $currentLocale === $code ? 'active' : '' }}" href="{{ route('lang.switch', $code) }}">
                    {{ $label }}
                </a>
            </li>
        @endforeach
    </ul>
</div>
