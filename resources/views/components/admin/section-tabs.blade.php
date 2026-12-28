@props(['items' => []])

@php
    $authUser = Auth::user();
    $visible = array_values(array_filter($items, static function (array $item) use ($authUser): bool {
        if (!Route::has($item['route'])) {
            return false;
        }
        if (isset($item['perm']) && $authUser && !$authUser->hasPermission($item['perm'])) {
            return false;
        }
        return true;
    }));
@endphp

@if(count($visible) > 1)
    <ul class="nav nav-pills flex-wrap gap-1 mb-3 border-bottom pb-2">
        @foreach($visible as $item)
            <li class="nav-item">
                <a class="nav-link py-1 px-3 d-inline-flex align-items-center gap-2 {{ request()->routeIs($item['match'] ?? $item['route']) ? 'active' : '' }}"
                   href="{{ route($item['route']) }}">
                    @if(!empty($item['icon']))
                        <i class="bi {{ $item['icon'] }}"></i>
                    @endif
                    <span>{{ $item['label'] }}</span>
                </a>
            </li>
        @endforeach
    </ul>
@endif
