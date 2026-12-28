@extends('layouts.admin')

@section('title', __('messages.player_logs.title'))

@section('content')
<x-admin.page-header :title="__('messages.player_logs.title')" icon="bi-bug">
    <form action="{{ route('admin.player-logs.prune') }}" method="POST" class="d-inline-flex align-items-center gap-2"
          onsubmit="return confirm(@json(__('messages.player_logs.confirm_prune')));">
        @csrf
        <div class="input-group input-group-sm" style="width: auto;">
            <input type="number" name="days" value="30" min="1" max="3650" class="form-control" style="width: 72px;"
                   aria-label="{{ __('messages.player_logs.prune_days') }}">
            <span class="input-group-text">{{ __('messages.player_logs.days') }}</span>
            <button type="submit" class="btn btn-outline-danger btn-sm">
                <i class="bi bi-trash"></i> {{ __('messages.player_logs.prune_btn') }}
            </button>
        </div>
    </form>
</x-admin.page-header>

<p class="text-secondary small mb-3">{{ __('messages.player_logs.intro') }}</p>

<div class="card shadow-sm mb-3">
    <div class="card-body py-2">
        <form method="GET" action="{{ route('admin.player-logs') }}" class="row g-2 align-items-center">
            <div class="col-md-6">
                <input type="text" name="q" value="{{ $search }}" class="form-control form-control-sm"
                       placeholder="{{ __('messages.player_logs.search_placeholder') }}">
            </div>
            <div class="col-md-3">
                <select name="source" class="form-select form-select-sm">
                    <option value="">{{ __('messages.player_logs.all_sources') }}</option>
                    <option value="combined" {{ $source === 'combined' ? 'selected' : '' }}>{{ __('messages.player_logs.source_combined') }}</option>
                    <option value="launcher" {{ $source === 'launcher' ? 'selected' : '' }}>{{ __('messages.player_logs.source_launcher') }}</option>
                    <option value="minecraft" {{ $source === 'minecraft' ? 'selected' : '' }}>{{ __('messages.player_logs.source_minecraft') }}</option>
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary btn-sm flex-grow-1">
                    <i class="bi bi-search"></i> {{ __('messages.player_logs.filter') }}
                </button>
                @if($search !== '' || $source !== '')
                    <a href="{{ route('admin.player-logs') }}" class="btn btn-outline-secondary btn-sm">
                        <i class="bi bi-x-lg"></i>
                    </a>
                @endif
            </div>
        </form>
    </div>
</div>

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover table-sm align-middle mb-0">
            <thead>
                <tr>
                    <th>{{ __('messages.player_logs.col_id') }}</th>
                    <th>{{ __('messages.player_logs.col_source') }}</th>
                    <th>{{ __('messages.player_logs.col_instance') }}</th>
                    <th>{{ __('messages.player_logs.col_env') }}</th>
                    <th>{{ __('messages.player_logs.col_size') }}</th>
                    <th>{{ __('messages.player_logs.col_date') }}</th>
                    <th class="text-end">{{ __('messages.common.actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($logs as $log)
                    <tr>
                        <td>
                            <a href="{{ route('admin.player-logs.show', $log->id) }}" class="font-monospace fw-semibold text-decoration-none">
                                {{ $log->report_id }}
                            </a>
                        </td>
                        <td>
                            <span class="badge text-bg-secondary">{{ match($log->source) { 'launcher' => __('messages.player_logs.source_launcher'), 'minecraft' => __('messages.player_logs.source_minecraft'), default => __('messages.player_logs.source_combined'), } }}</span>
                        </td>
                        <td>{{ $log->instance_slug ?: '—' }}</td>
                        <td class="small text-secondary">
                            {{ trim(($log->mc_version ?: '') . ' ' . ($log->loader ?: '')) ?: '—' }}
                            @if($log->os)
                                <span class="ms-1">({{ $log->os }})</span>
                            @endif
                        </td>
                        <td class="small">{{ number_format($log->size_bytes / 1024, 1) }} KB</td>
                        <td class="small text-secondary">{{ $log->created_at?->format('Y-m-d H:i') }}</td>
                        <td class="text-end text-nowrap">
                            <a href="{{ route('admin.player-logs.show', $log->id) }}" class="btn btn-sm btn-outline-primary">
                                <i class="bi bi-eye"></i>
                            </a>
                            <a href="{{ route('admin.player-logs.download', $log->id) }}" class="btn btn-sm btn-outline-secondary">
                                <i class="bi bi-download"></i>
                            </a>
                            <form action="{{ route('admin.player-logs.destroy', $log->id) }}" method="POST" class="d-inline"
                                  onsubmit="return confirm(@json(__('messages.player_logs.confirm_delete')));">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center text-secondary py-4">
                            {{ __('messages.player_logs.empty') }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($logs->hasPages())
        <div class="card-footer">
            {{ $logs->links() }}
        </div>
    @endif
</div>
@endsection
