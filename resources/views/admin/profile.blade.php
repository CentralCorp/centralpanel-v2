@extends('layouts.admin')

@section('title', __('messages.profile.title'))

@section('content')
<x-admin.page-header :title="__('messages.profile.title')" icon="bi-person-gear" />

@if($user->isTwoFactorRequired() && !$user->hasTwoFactorEnabled())
    <div class="alert alert-warning d-flex align-items-center gap-2">
        <i class="bi bi-exclamation-triangle-fill fs-5"></i>
        <div>{{ __('messages.two_factor.setup_required_flash') }}</div>
    </div>
@endif

@if(!empty($recoveryCodes))
    <div class="alert alert-info border-info">
        <h3 class="h6 fw-bold mb-2">
            <i class="bi bi-key-fill me-1"></i>
            {{ __('messages.two_factor.recovery_codes_title') }}
        </h3>
        <p class="small mb-3">{{ __('messages.two_factor.recovery_codes_hint') }}</p>
        <div class="row g-2 font-monospace mb-2">
            @foreach($recoveryCodes as $code)
                <div class="col-6 col-md-3">
                    <div class="border rounded bg-body px-2 py-1 text-center fw-semibold user-select-all">{{ $code }}</div>
                </div>
            @endforeach
        </div>
    </div>
@endif

<div class="row g-4">
    <div class="col-lg-5">
        <div class="card shadow-sm h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h2 class="h5 mb-0">{{ __('messages.profile.account_info') }}</h2>
                @if($user->panelRole)
                    <span class="badge" style="background-color: {{ $user->panelRole->color }};">{{ $user->panelRole->name }}</span>
                @endif
            </div>
            <div class="card-body">
                <form action="{{ route('admin.profile.update') }}" method="POST">
                    @csrf
                    @method('PUT')

                    <div class="mb-3">
                        <label for="profile_name" class="form-label">{{ __('messages.users.name') }}</label>
                        <input type="text" class="form-control @error('name') is-invalid @enderror"
                               id="profile_name" name="name" value="{{ old('name', $user->name) }}" required>
                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="mb-3">
                        <label for="profile_email" class="form-label">{{ __('messages.users.email') }}</label>
                        <input type="email" class="form-control @error('email') is-invalid @enderror"
                               id="profile_email" name="email" value="{{ old('email', $user->email) }}" required>
                        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <hr class="my-4">
                    <h3 class="h6 fw-semibold mb-3">{{ __('messages.profile.change_password') }}</h3>

                    <div class="mb-3">
                        <label for="current_password" class="form-label">{{ __('messages.profile.current_password') }}</label>
                        <input type="password" class="form-control @error('current_password') is-invalid @enderror"
                               id="current_password" name="current_password" autocomplete="current-password">
                        @error('current_password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="mb-3">
                        <label for="password" class="form-label">{{ __('messages.users.new_password') }}</label>
                        <input type="password" class="form-control @error('password') is-invalid @enderror"
                               id="password" name="password" placeholder="{{ __('messages.users.password_keep_empty') }}" autocomplete="new-password">
                        @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="mb-3">
                        <label for="password_confirmation" class="form-label">{{ __('messages.users.password_confirm') }}</label>
                        <input type="password" class="form-control" id="password_confirmation" name="password_confirmation" autocomplete="new-password">
                    </div>

                    <button type="submit" class="btn btn-primary btn-icon">
                        <i class="bi bi-save"></i>
                        {{ __('messages.common.save') }}
                    </button>
                </form>

                @if($user->last_login_at || $user->last_login_ip)
                    <hr class="my-4">
                    <div class="small text-secondary">
                        <div><strong>{{ __('messages.users.last_login') }}:</strong> {{ $user->last_login_at?->format('Y-m-d H:i:s') ?? '—' }}</div>
                        <div><strong>{{ __('messages.audit_logs.ip') }}:</strong> <code>{{ $user->last_login_ip ?? '—' }}</code></div>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card shadow-sm h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h2 class="h5 mb-0">
                    <i class="bi bi-shield-lock me-2"></i>
                    {{ __('messages.two_factor.section_title') }}
                </h2>
                @if($user->hasTwoFactorEnabled())
                    <span class="badge text-bg-success">{{ __('messages.two_factor.status_enabled') }}</span>
                @elseif($user->isTwoFactorRequired())
                    <span class="badge text-bg-warning">{{ __('messages.two_factor.status_required_pending') }}</span>
                @else
                    <span class="badge text-bg-secondary">{{ __('messages.two_factor.status_disabled') }}</span>
                @endif
            </div>
            <div class="card-body">
                @if(!$user->hasTwoFactorEnabled())
                    <p class="text-secondary small mb-3">{{ __('messages.two_factor.setup_intro') }}</p>

                    <div class="row g-4 align-items-center mb-4">
                        <div class="col-sm-auto text-center">
                            <div class="d-inline-block p-2 bg-white border rounded shadow-sm">
                                {!! $qrSvg !!}
                            </div>
                        </div>
                        <div class="col-sm">
                            <ol class="small mb-3 ps-3">
                                <li>{{ __('messages.two_factor.step_1') }}</li>
                                <li>{{ __('messages.two_factor.step_2') }}</li>
                                <li>{{ __('messages.two_factor.step_3') }}</li>
                            </ol>
                            <label class="form-label small fw-semibold mb-1">{{ __('messages.two_factor.manual_key') }}</label>
                            <div class="input-group input-group-sm">
                                <input type="text" class="form-control font-monospace" id="totpSecretField" value="{{ $pendingFormatted }}" readonly>
                                <button type="button" class="btn btn-outline-secondary" onclick="navigator.clipboard?.writeText('{{ $pendingSecret }}')">
                                    <i class="bi bi-clipboard"></i>
                                </button>
                            </div>
                        </div>
                    </div>

                    <form action="{{ route('admin.profile.2fa.enable') }}" method="POST" class="row g-2 align-items-end">
                        @csrf
                        <div class="col-sm-6">
                            <label for="two_factor_code" class="form-label">{{ __('messages.two_factor.verification_code') }}</label>
                            <input type="text"
                                   class="form-control font-monospace @error('two_factor_code') is-invalid @enderror"
                                   id="two_factor_code"
                                   name="code"
                                   inputmode="numeric"
                                   autocomplete="one-time-code"
                                   placeholder="123456"
                                   required>
                            @error('two_factor_code')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-sm-auto">
                            <button type="submit" class="btn btn-success btn-icon">
                                <i class="bi bi-shield-check"></i>
                                {{ __('messages.two_factor.enable_btn') }}
                            </button>
                        </div>
                    </form>
                @else
                    <p class="text-secondary small mb-4">
                        {{ __('messages.two_factor.enabled_info', ['date' => $user->two_factor_confirmed_at?->format('Y-m-d H:i') ?? '']) }}
                    </p>

                    <div class="border rounded p-3 mb-3">
                        <h3 class="h6 fw-semibold mb-2">{{ __('messages.two_factor.regenerate_recovery_title') }}</h3>
                        <p class="small text-secondary mb-3">{{ __('messages.two_factor.regenerate_recovery_hint') }}</p>
                        <form action="{{ route('admin.profile.2fa.recovery') }}" method="POST" class="row g-2 align-items-end">
                            @csrf
                            <div class="col-sm-6">
                                <label for="recovery_password" class="form-label small">{{ __('messages.profile.current_password') }}</label>
                                <input type="password" class="form-control form-control-sm @error('recovery_password') is-invalid @enderror"
                                       id="recovery_password" name="current_password" required>
                                @error('recovery_password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-sm-auto">
                                <button type="submit" class="btn btn-sm btn-outline-primary btn-icon">
                                    <i class="bi bi-arrow-repeat"></i>
                                    {{ __('messages.two_factor.regenerate_btn') }}
                                </button>
                            </div>
                        </form>
                    </div>

                    @if(!$user->isTwoFactorRequired())
                        <div class="border border-danger rounded p-3">
                            <h3 class="h6 fw-semibold text-danger mb-2">{{ __('messages.two_factor.disable_title') }}</h3>
                            <form action="{{ route('admin.profile.2fa.disable') }}" method="POST" class="row g-2 align-items-end">
                                @csrf
                                <div class="col-sm-6">
                                    <label for="disable_password" class="form-label small">{{ __('messages.profile.current_password') }}</label>
                                    <input type="password" class="form-control form-control-sm @error('disable_password') is-invalid @enderror"
                                           id="disable_password" name="current_password" required>
                                    @error('disable_password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-sm-auto">
                                    <button type="submit" class="btn btn-sm btn-outline-danger btn-icon" data-confirm="{{ __('messages.two_factor.confirm_disable') }}">
                                        <i class="bi bi-shield-slash"></i>
                                        {{ __('messages.two_factor.disable_btn') }}
                                    </button>
                                </div>
                            </form>
                        </div>
                    @else
                        <div class="alert alert-warning small mb-0">
                            <i class="bi bi-lock-fill me-1"></i>
                            {{ __('messages.two_factor.cannot_disable_required') }}
                        </div>
                    @endif
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
