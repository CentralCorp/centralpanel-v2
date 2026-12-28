@extends('layouts.admin')

@section('title', __('messages.rbac.forbidden_title'))

@section('content')
<div class="card shadow-sm my-4">
    <div class="card-body text-center py-5">
        <div class="text-danger mb-3" style="font-size: 3rem;">
            <i class="bi bi-shield-x"></i>
        </div>
        <h2 class="h4 fw-bold mb-2">{{ __('messages.rbac.forbidden_title') }}</h2>
        <p class="text-secondary mb-4">{{ __('messages.rbac.forbidden') }}</p>
        @if(!empty($permission))
            <p class="small text-muted mb-4">
                {{ __('messages.rbac.missing_permission') }}: <code>{{ $permission }}</code>
            </p>
        @endif
        <div class="d-flex justify-content-center gap-2">
            <a href="{{ route('admin.profile') }}" class="btn btn-outline-primary btn-icon">
                <i class="bi bi-person-circle"></i>
                {{ __('messages.profile.title') }}
            </a>
            @if(Auth::user()?->hasPermission('dashboard.view'))
                <a href="{{ route('admin.index') }}" class="btn btn-primary btn-icon">
                    <i class="bi bi-speedometer2"></i>
                    {{ __('messages.dashboard.title') }}
                </a>
            @endif
        </div>
    </div>
</div>
@endsection
