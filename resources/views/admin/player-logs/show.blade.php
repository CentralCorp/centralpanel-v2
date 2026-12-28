@extends('layouts.admin')

@section('title', __('messages.player_logs.view_title', ['id' => $log->report_id]))

@section('content')
<x-admin.page-header :title="__('messages.player_logs.view_title', ['id' => $log->report_id])" icon="bi-bug">
    <a href="{{ route('admin.player-logs') }}" class="btn btn-outline-secondary btn-sm btn-icon">
        <i class="bi bi-arrow-left"></i> {{ __('messages.player_logs.back') }}
    </a>
    <button type="button" class="btn btn-outline-primary btn-sm btn-icon" id="copyReportIdBtn" data-id="{{ $log->report_id }}">
        <i class="bi bi-clipboard"></i> {{ __('messages.player_logs.copy_id') }}
    </button>
    <a href="{{ route('admin.player-logs.download', $log->id) }}" class="btn btn-primary btn-sm btn-icon">
        <i class="bi bi-download"></i> {{ __('messages.player_logs.download') }}
    </a>
    <form action="{{ route('admin.player-logs.destroy', $log->id) }}" method="POST" class="d-inline"
          onsubmit="return confirm(@json(__('messages.player_logs.confirm_delete')));">
        @csrf
        @method('DELETE')
        <button type="submit" class="btn btn-outline-danger btn-sm btn-icon">
            <i class="bi bi-trash"></i> {{ __('messages.player_logs.delete') }}
        </button>
    </form>
</x-admin.page-header>

<div class="alert alert-info py-2 small d-flex align-items-center gap-2 mb-3">
    <i class="bi bi-shield-check"></i>
    <span>{{ __('messages.player_logs.anonymized_notice') }}</span>
</div>

<div class="card shadow-sm mb-3">
    <div class="card-body py-2">
        <div class="row g-2 small">
            <div class="col-md-2">
                <div class="text-secondary">{{ __('messages.player_logs.col_id') }}</div>
                <div class="font-monospace fw-bold">{{ $log->report_id }}</div>
            </div>
            <div class="col-md-2">
                <div class="text-secondary">{{ __('messages.player_logs.col_source') }}</div>
                <div><span class="badge text-bg-secondary">{{ match($log->source) { 'launcher' => __('messages.player_logs.source_launcher'), 'minecraft' => __('messages.player_logs.source_minecraft'), default => __('messages.player_logs.source_combined'), } }}</span></div>
            </div>
            <div class="col-md-2">
                <div class="text-secondary">{{ __('messages.player_logs.col_instance') }}</div>
                <div>{{ $log->instance_slug ?: '—' }}</div>
            </div>
            <div class="col-md-2">
                <div class="text-secondary">{{ __('messages.player_logs.col_launcher') }}</div>
                <div>{{ $log->launcher_version ?: '—' }}</div>
            </div>
            <div class="col-md-2">
                <div class="text-secondary">{{ __('messages.player_logs.col_env') }}</div>
                <div>{{ trim(($log->mc_version ?: '') . ' ' . ($log->loader ?: '')) ?: '—' }} {{ $log->os ? '(' . $log->os . ')' : '' }}</div>
            </div>
            <div class="col-md-2">
                <div class="text-secondary">{{ __('messages.player_logs.col_date') }}</div>
                <div>{{ $log->created_at?->format('Y-m-d H:i:s') }}</div>
            </div>
        </div>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-header d-flex justify-content-between align-items-center py-2">
        <span class="small fw-semibold">{{ __('messages.player_logs.content_title') }}</span>
        <span class="small text-secondary">{{ number_format($log->size_bytes / 1024, 1) }} KB</span>
    </div>
    <div class="card-body p-0">
        <pre class="mb-0 p-3 bg-body-tertiary font-monospace small" style="max-height: 70vh; overflow: auto; white-space: pre-wrap; word-break: break-word;">{{ $log->content }}</pre>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.getElementById('copyReportIdBtn')?.addEventListener('click', async function () {
    const id = this.dataset.id || '';
    try {
        await navigator.clipboard.writeText(id);
        this.innerHTML = `<i class="bi bi-check2"></i> ${@json(__('messages.player_logs.copied'))}`;
        setTimeout(() => {
            this.innerHTML = `<i class="bi bi-clipboard"></i> ${@json(__('messages.player_logs.copy_id'))}`;
        }, 1600);
    } catch (_) {}
});
</script>
@endpush
