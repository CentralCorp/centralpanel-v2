@extends('layouts.admin')

@section('title', __('messages.users.edit_user'))
@section('page-title', __('messages.users.edit_user'))

@section('content')
<div class="card shadow-sm mb-3">
    <div class="card-body">
        <form action="{{ route('admin.users.update', $user->id) }}" method="POST">
            @csrf
            @method('PUT')

            <div class="mb-3">
                <label for="name" class="form-label">{{ __('messages.users.name') }}</label>
                <input type="text" class="form-control @error('name') is-invalid @enderror" id="name"
                       name="name" value="{{ old('name', $user->name) }}" required>
                @error('name')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="mb-3">
                <label for="email" class="form-label">{{ __('messages.users.email') }}</label>
                <input type="email" class="form-control @error('email') is-invalid @enderror" id="email"
                       name="email" value="{{ old('email', $user->email) }}" required>
                @error('email')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <label for="panel_role_id" class="form-label">{{ __('messages.panel_roles.role') }}</label>
                    <select class="form-select @error('panel_role_id') is-invalid @enderror" id="panel_role_id" name="panel_role_id" required>
                        @foreach($panelRoles as $role)
                            <option value="{{ $role->id }}" {{ (int) old('panel_role_id', $user->panel_role_id) === (int) $role->id ? 'selected' : '' }}>
                                {{ $role->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('panel_role_id')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="col-md-6 d-flex align-items-end">
                    <div class="form-check form-switch mb-2">
                        <input class="form-check-input" type="checkbox" role="switch" id="two_factor_required" name="two_factor_required" value="1"
                               {{ old('two_factor_required', $user->two_factor_required) ? 'checked' : '' }}>
                        <label class="form-check-label" for="two_factor_required">{{ __('messages.two_factor.require_label') }}</label>
                    </div>
                </div>
            </div>

            <div class="row g-3">
                <div class="col-md-6">
                    <label for="password" class="form-label">{{ __('messages.users.new_password') }}</label>
                    <input type="password" class="form-control @error('password') is-invalid @enderror"
                           id="password" name="password" placeholder="{{ __('messages.users.password_keep_empty') }}">
                    @error('password')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="col-md-6">
                    <label for="password_confirmation" class="form-label">{{ __('messages.users.password_confirm') }}</label>
                    <input type="password" class="form-control" id="password_confirmation"
                           name="password_confirmation">
                </div>
            </div>

            <div class="d-flex gap-2 mt-4">
                <button type="submit" class="btn btn-primary btn-icon">
                    <i class="bi bi-save"></i>
                    {{ __('messages.common.update') }}
                </button>
                <a href="{{ route('admin.users') }}" class="btn btn-outline-secondary">{{ __('messages.common.back') }}</a>
            </div>
        </form>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h2 class="h6 mb-0"><i class="bi bi-shield-lock me-2"></i>{{ __('messages.two_factor.section_title') }}</h2>
        @if($user->hasTwoFactorEnabled())
            <span class="badge text-bg-success">{{ __('messages.two_factor.status_enabled') }}</span>
        @elseif($user->isTwoFactorRequired())
            <span class="badge text-bg-warning">{{ __('messages.two_factor.status_required_pending') }}</span>
        @else
            <span class="badge text-bg-secondary">{{ __('messages.two_factor.status_disabled') }}</span>
        @endif
    </div>
    <div class="card-body d-flex justify-content-between align-items-center flex-wrap gap-3">
        <div class="small text-secondary">
            {{ __('messages.two_factor.admin_reset_hint') }}
        </div>
        @if($user->hasTwoFactorEnabled())
            <form action="{{ route('admin.users.reset-2fa', $user->id) }}" method="POST">
                @csrf
                <button type="submit" class="btn btn-sm btn-outline-danger btn-icon" data-confirm="{{ __('messages.two_factor.confirm_admin_reset') }}">
                    <i class="bi bi-arrow-counterclockwise"></i>
                    {{ __('messages.two_factor.admin_reset_btn') }}
                </button>
            </form>
        @endif
    </div>
</div>
@endsection
