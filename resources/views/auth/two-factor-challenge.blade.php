@extends('layouts.guest')

@section('title', __('messages.two_factor.challenge_title') . ' - ' . config('app.name', 'CentralCorp Panel'))
@section('subtitle', __('messages.two_factor.challenge_subtitle'))

@section('content')
    <div class="text-center mb-3">
        <span class="badge text-bg-primary px-3 py-2">
            <i class="bi bi-shield-lock me-1"></i>
            {{ __('messages.two_factor.badge') }}
        </span>
    </div>

    <h2 class="h5 text-center fw-bold mb-2">{{ __('messages.two_factor.challenge_title') }}</h2>
    <p class="text-secondary small text-center mb-4">{{ __('messages.two_factor.challenge_hint') }}</p>

    <form method="POST" action="{{ route('two-factor.verify') }}">
        @csrf

        <div class="mb-4">
            <label for="code" class="form-label small">{{ __('messages.two_factor.code_or_recovery') }}</label>
            <input type="text"
                   class="form-control form-control-lg text-center font-monospace @error('code') is-invalid @enderror"
                   id="code"
                   name="code"
                   required
                   autofocus
                   autocomplete="one-time-code"
                   placeholder="123456">
            @error('code')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <button type="submit" class="btn btn-primary btn-icon w-100 mb-3">
            <i class="bi bi-shield-check"></i>
            {{ __('messages.two_factor.verify_btn') }}
        </button>
    </form>

    <div class="text-center">
        <form action="{{ route('logout') }}" method="POST" class="d-inline">
            @csrf
            <button type="submit" class="btn btn-link btn-sm text-secondary text-decoration-none">
                <i class="bi bi-box-arrow-right me-1"></i>
                {{ __('messages.navbar.logout') }}
            </button>
        </form>
    </div>
@endsection
