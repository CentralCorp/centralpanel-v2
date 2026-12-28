@extends('layouts.admin')

@section('title', __('messages.users.title'))

@section('content')
<x-admin.page-header :title="__('messages.users.header')" icon="bi-people">
    <a class="btn btn-primary btn-icon" href="{{ route('admin.users.create') }}">
        <i class="bi bi-person-plus"></i>
        {{ __('messages.users.add_user') }}
    </a>
</x-admin.page-header>

<div class="card shadow-sm">
    <div class="card-header">
        <h2 class="h5 mb-0">{{ __('messages.users.list') }}</h2>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th>{{ __('messages.users.id') }}</th>
                        <th>{{ __('messages.users.name') }}</th>
                        <th>{{ __('messages.users.email') }}</th>
                        <th>{{ __('messages.panel_roles.role') }}</th>
                        <th>{{ __('messages.two_factor.column') }}</th>
                        <th>{{ __('messages.users.last_login') }}</th>
                        <th class="text-end">{{ __('messages.common.actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($users as $user)
                        <tr>
                            <td>{{ $user->id }}</td>
                            <td>{{ $user->name }}</td>
                            <td>{{ $user->email }}</td>
                            <td>
                                @if($user->panelRole)
                                    <span class="badge" style="background-color: {{ $user->panelRole->color }};">{{ $user->panelRole->name }}</span>
                                @elseif($user->isAdmin())
                                    <span class="badge text-bg-danger">{{ __('messages.common.admin_badge') }}</span>
                                @else
                                    <span class="badge text-bg-secondary">—</span>
                                @endif
                            </td>
                            <td>
                                @if($user->hasTwoFactorEnabled())
                                    <span class="badge text-bg-success"><i class="bi bi-shield-check me-1"></i>{{ __('messages.two_factor.status_enabled') }}</span>
                                @elseif($user->isTwoFactorRequired())
                                    <span class="badge text-bg-warning"><i class="bi bi-exclamation-triangle me-1"></i>{{ __('messages.two_factor.status_required_pending') }}</span>
                                @else
                                    <span class="badge text-bg-secondary">{{ __('messages.two_factor.status_disabled') }}</span>
                                @endif
                            </td>
                            <td class="small">
                                @if($user->last_login_at)
                                    <div class="font-monospace">{{ $user->last_login_at->format('Y-m-d H:i') }}</div>
                                    @if($user->last_login_ip)
                                        <button type="button"
                                                class="btn btn-sm btn-outline-secondary py-0 px-1 font-monospace js-reveal-ip"
                                                data-ip="{{ $user->last_login_ip }}"
                                                data-revealed="0"
                                                title="{{ __('messages.audit_logs.click_to_reveal_ip') }}">
                                            <i class="bi bi-eye me-1"></i><span>•••.•••.•••.•••</span>
                                        </button>
                                    @else
                                        <div class="text-secondary">—</div>
                                    @endif
                                @else
                                    <span class="text-secondary">—</span>
                                @endif
                            </td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('admin.users.edit', $user->id) }}" class="btn btn-sm btn-outline-primary btn-icon">
                                    <i class="bi bi-pencil"></i>
                                    {{ __('messages.common.edit') }}
                                </a>
                                @if((int) Auth::id() !== (int) $user->id)
                                    <form action="{{ route('admin.users.delete', $user->id) }}" method="POST" class="d-inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger btn-icon" data-confirm="{{ __('messages.users.confirm_delete_user') }}">
                                            <i class="bi bi-trash"></i>
                                            {{ __('messages.common.delete') }}
                                        </button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.querySelectorAll('.js-reveal-ip').forEach((btn) => {
    btn.addEventListener('click', () => {
        const revealed = btn.dataset.revealed === '1';
        const span = btn.querySelector('span');
        const icon = btn.querySelector('i');
        span.textContent = revealed ? '•••.•••.•••.•••' : (btn.dataset.ip || '');
        icon.className = revealed ? 'bi bi-eye me-1' : 'bi bi-eye-slash me-1';
        btn.dataset.revealed = revealed ? '0' : '1';
    });
});
</script>
@endpush
