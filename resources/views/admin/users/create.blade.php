@extends('layouts.admin')

@section('title', __('messages.users.add_user'))
@section('page-title', __('messages.users.add_user'))

@section('content')
<div class="card shadow-sm">
    <div class="card-body">
        <form action="{{ route('admin.users.add') }}" method="POST">
            @csrf

            <div class="mb-3">
                <label for="name" class="form-label">{{ __('messages.users.name') }}</label>
                <input type="text" class="form-control @error('name') is-invalid @enderror"
                       id="name" name="name" value="{{ old('name') }}" required>
                @error('name')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="mb-3">
                <label for="email" class="form-label">{{ __('messages.users.email') }}</label>
                <input type="email" class="form-control @error('email') is-invalid @enderror"
                       id="email" name="email" value="{{ old('email') }}" required>
                @error('email')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <label for="panel_role_id" class="form-label">{{ __('messages.panel_roles.role') }}</label>
                    <select class="form-select @error('panel_role_id') is-invalid @enderror" id="panel_role_id" name="panel_role_id" required>
                        @foreach($panelRoles as $role)
                            <option value="{{ $role->id }}" {{ (string) old('panel_role_id') === (string) $role->id ? 'selected' : '' }}>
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
                        <input class="form-check-input" type="checkbox" role="switch" id="two_factor_required" name="two_factor_required" value="1" {{ old('two_factor_required') ? 'checked' : '' }}>
                        <label class="form-check-label" for="two_factor_required">{{ __('messages.two_factor.require_label') }}</label>
                    </div>
                </div>
            </div>

            <div class="row g-3">
                <div class="col-md-6">
                    <label for="password" class="form-label">{{ __('messages.users.password') }}</label>
                    <input type="password" class="form-control @error('password') is-invalid @enderror"
                           id="password" name="password" required>
                    @error('password')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="col-md-6">
                    <label for="password_confirmation" class="form-label">{{ __('messages.users.password_confirm') }}</label>
                    <input type="password" class="form-control"
                           id="password_confirmation" name="password_confirmation" required>
                </div>
            </div>

            <div class="d-flex gap-2 mt-4">
                <button type="submit" class="btn btn-primary btn-icon">
                    <i class="bi bi-person-plus"></i>
                    {{ __('messages.common.add') }}
                </button>
                <a href="{{ route('admin.users') }}" class="btn btn-outline-secondary">{{ __('messages.common.back') }}</a>
            </div>
        </form>
    </div>
</div>
@endsection
