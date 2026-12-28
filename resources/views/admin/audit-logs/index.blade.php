@extends('layouts.admin')

@section('title', __('messages.audit_logs.title'))

@section('content')
<x-admin.page-header :title="__('messages.audit_logs.title')" icon="bi-journal-text">
    <a class="btn btn-outline-primary btn-icon" href="{{ route('admin.audit-logs.export', request()->query()) }}">
        <i class="bi bi-download"></i>
        {{ __('messages.audit_logs.export_csv') }}
    </a>
</x-admin.page-header>

<div class="card shadow-sm mb-3">
    <div class="card-body">
        <form method="GET" action="{{ route('admin.audit-logs') }}" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small mb-1">{{ __('messages.audit_logs.search') }}</label>
                <input type="text" name="q" class="form-control form-control-sm" value="{{ request('q') }}" placeholder="{{ __('messages.audit_logs.search_placeholder') }}">
            </div>
            <div class="col-md-2">
                <label class="form-label small mb-1">{{ __('messages.audit_logs.user') }}</label>
                <select name="user_id" class="form-select form-select-sm">
                    <option value="">{{ __('messages.audit_logs.all') }}</option>
                    @foreach($users as $u)
                        <option value="{{ $u->id }}" {{ (string) request('user_id') === (string) $u->id ? 'selected' : '' }}>
                            {{ $u->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small mb-1">{{ __('messages.audit_logs.action') }}</label>
                <select name="action" class="form-select form-select-sm">
                    <option value="">{{ __('messages.audit_logs.all') }}</option>
                    @foreach($actions as $act)
                        <option value="{{ $act }}" {{ request('action') === $act ? 'selected' : '' }}>{{ $act }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-1">
                <label class="form-label small mb-1">{{ __('messages.audit_logs.severity') }}</label>
                <select name="severity" class="form-select form-select-sm">
                    <option value="">{{ __('messages.audit_logs.all') }}</option>
                    @foreach(['info', 'success', 'warning', 'danger'] as $sev)
                        <option value="{{ $sev }}" {{ request('severity') === $sev ? 'selected' : '' }}>{{ strtoupper($sev) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small mb-1">{{ __('messages.audit_logs.from') }}</label>
                <input type="date" name="from" class="form-control form-control-sm" value="{{ request('from') }}">
            </div>
            <div class="col-md-2 d-flex gap-1">
                <div class="flex-grow-1">
                    <label class="form-label small mb-1">{{ __('messages.audit_logs.to') }}</label>
                    <input type="date" name="to" class="form-control form-control-sm" value="{{ request('to') }}">
                </div>
                <button type="submit" class="btn btn-sm btn-primary align-self-end" aria-label="{{ __('messages.audit_logs.filter') }}">
                    <i class="bi bi-funnel"></i>
                </button>
            </div>
        </form>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-sm align-middle">
                <thead>
                    <tr>
                        <th>{{ __('messages.audit_logs.time') }}</th>
                        <th>{{ __('messages.audit_logs.user') }}</th>
                        <th>{{ __('messages.audit_logs.action') }}</th>
                        <th>{{ __('messages.audit_logs.ip') }}</th>
                        <th>{{ __('messages.audit_logs.description') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($logs as $log)
                        @php
                            $badgeClass = match($log->severity) {
                                'success' => 'text-bg-success',
                                'warning' => 'text-bg-warning',
                                'danger' => 'text-bg-danger',
                                default => 'text-bg-secondary',
                            };
                        @endphp
                        <tr>
                            <td class="text-nowrap small font-monospace">{{ $log->created_at?->format('Y-m-d H:i:s') }}</td>
                            <td class="small">
                                <div>{{ $log->user_name ?: '—' }}</div>
                                @if($log->user_email)
                                    <div class="text-secondary">{{ $log->user_email }}</div>
                                @endif
                            </td>
                            <td class="text-nowrap">
                                <span class="badge {{ $badgeClass }} font-monospace">{{ $log->action }}</span>
                            </td>
                            <td class="text-nowrap small font-monospace">{{ $log->ip_address ?: '—' }}</td>
                            <td class="small">
                                <div>{{ $log->description ?: '—' }}</div>
                                @if($log->user_agent)
                                    <div class="text-secondary text-truncate" style="max-width: 340px;" title="{{ $log->user_agent }}">
                                        {{ $log->user_agent }}
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center text-secondary py-4">{{ __('messages.audit_logs.empty') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="d-flex justify-content-between align-items-center mt-3 flex-wrap gap-2">
            <div>{{ $logs->links() }}</div>
            @if(Auth::user()?->hasPermission('users.manage'))
                <form action="{{ route('admin.audit-logs.prune') }}" method="POST" class="d-flex align-items-center gap-2">
                    @csrf
                    <label class="small text-secondary mb-0">{{ __('messages.audit_logs.prune_older_than') }}</label>
                    <input type="number" name="days" value="90" min="7" max="3650" class="form-control form-control-sm" style="width: 80px;">
                    <button type="submit" class="btn btn-sm btn-outline-danger" data-confirm="{{ __('messages.audit_logs.confirm_prune') }}">
                        <i class="bi bi-trash"></i>
                        {{ __('messages.audit_logs.prune_btn') }}
                    </button>
                </form>
            @endif
        </div>
    </div>
</div>
@endsection
