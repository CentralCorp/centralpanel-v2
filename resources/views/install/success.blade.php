@extends('layouts.install')

@section('title', __('messages.install.success_page_title'))
@section('subtitle', __('messages.install.success_subtitle'))

@section('content')
<div class="text-center">
    <div class="panel-title-icon mx-auto mb-3 text-success">
        <i class="bi bi-check-lg"></i>
    </div>
    <h2 class="h4 fw-bold mb-2">{{ __('messages.install.success_heading') }}</h2>
    <p class="text-secondary mb-4">{{ __('messages.install.success_message') }}</p>
</div>

<div class="panel-muted-surface p-3 mb-4">
    <div class="d-flex align-items-center gap-3 mb-3">
        <span class="panel-title-icon"><i class="bi bi-database-check"></i></span>
        <div>
            <div class="fw-semibold">{{ __('messages.install.step_db_done') }}</div>
            <div class="text-secondary small">{{ __('messages.install.step_db_desc') }}</div>
        </div>
    </div>
    <div class="d-flex align-items-center gap-3 mb-3">
        <span class="panel-title-icon"><i class="bi bi-person-check"></i></span>
        <div>
            <div class="fw-semibold">{{ __('messages.install.step_admin_done') }}</div>
            <div class="text-secondary small">{{ __('messages.install.step_admin_desc') }}</div>
        </div>
    </div>
    <div class="d-flex align-items-center gap-3">
        <span class="panel-title-icon"><i class="bi bi-rocket-takeoff"></i></span>
        <div>
            <div class="fw-semibold">{{ __('messages.install.step_ready_done') }}</div>
            <div class="text-secondary small">{{ __('messages.install.step_ready_desc') }}</div>
        </div>
    </div>
</div>

<a href="{{ url('/') }}" class="btn btn-primary btn-icon w-100 mb-3">
    <i class="bi bi-box-arrow-in-right"></i>
    {{ __('messages.install.access_panel') }}
</a>

<p class="text-secondary small text-center mb-0">
    {!! __('messages.install.redirect_countdown', ['seconds' => '<span id="countdown" class="text-primary fw-semibold">5</span>']) !!}
</p>
@endsection

@push('scripts')
<script>
    let seconds = 5;
    const countdown = setInterval(() => {
        seconds--;
        document.getElementById('countdown').textContent = seconds;
        if (seconds <= 0) {
            clearInterval(countdown);
            window.location.href = '{{ url('/') }}';
        }
    }, 1000);
</script>
@endpush
