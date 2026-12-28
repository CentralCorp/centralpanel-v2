<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use App\Support\AuditLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminAuditLogController extends Controller
{
    public function index(Request $request)
    {
        $query = $this->filteredQuery($request);
        $logs = $query->orderByDesc('created_at')->orderByDesc('id')->paginate(30)->withQueryString();
        $users = User::query()->orderBy('name')->get(['id', 'name', 'email']);
        $actions = AuditLog::query()->select('action')->distinct()->orderBy('action')->pluck('action');

        return view('admin.audit-logs.index', compact('logs', 'users', 'actions'));
    }

    public function export(Request $request): StreamedResponse
    {
        $logs = $this->filteredQuery($request)->orderByDesc('created_at')->orderByDesc('id')->limit(5000)->get();

        AuditLogger::log(
            'audit_logs.exported',
            'Exported ' . $logs->count() . ' audit log entries to CSV',
            'audit_log',
            null,
            ['count' => $logs->count()],
            'info'
        );

        $csvSafe = static function (?string $value): string {
            $v = (string) ($value ?? '');
            if ($v !== '' && preg_match('/^[=+\-@\t\r]/', $v)) {
                return "'" . $v;
            }
            return $v;
        };

        return response()->streamDownload(function () use ($logs, $csvSafe) {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }
            fputcsv($out, ['Timestamp', 'User', 'Email', 'Action', 'Severity', 'IP', 'Target Type', 'Target ID', 'Description', 'User Agent']);
            foreach ($logs as $log) {
                fputcsv($out, [
                    $log->created_at?->toIso8601String() ?? '',
                    $csvSafe($log->user_name),
                    $csvSafe($log->user_email),
                    $csvSafe($log->action),
                    $csvSafe($log->severity),
                    $csvSafe($log->ip_address),
                    $csvSafe($log->target_type),
                    $csvSafe($log->target_id),
                    $csvSafe($log->description),
                    $csvSafe($log->user_agent),
                ]);
            }
            fclose($out);
        }, 'audit-logs-' . now()->format('Y-m-d-His') . '.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function prune(Request $request)
    {
        $days = max(7, min(3650, (int) $request->input('days', 90)));
        $deleted = AuditLog::query()->where('created_at', '<', now()->subDays($days))->delete();

        AuditLogger::log(
            'audit_logs.pruned',
            "Pruned {$deleted} audit logs older than {$days} days",
            'audit_log',
            null,
            ['days' => $days, 'deleted' => $deleted],
            'warning'
        );

        return redirect()->route('admin.audit-logs')->with('success', __('messages.audit_logs.pruned', ['count' => $deleted, 'days' => $days]));
    }

    private function filteredQuery(Request $request): Builder
    {
        $query = AuditLog::query();

        if ($search = trim((string) $request->input('q', ''))) {
            $like = '%' . $search . '%';
            $query->where(function (Builder $q) use ($like) {
                $q->where('user_email', 'like', $like)
                    ->orWhere('user_name', 'like', $like)
                    ->orWhere('ip_address', 'like', $like)
                    ->orWhere('action', 'like', $like)
                    ->orWhere('description', 'like', $like)
                    ->orWhere('target_id', 'like', $like);
            });
        }

        if ($action = trim((string) $request->input('action', ''))) {
            $query->where('action', $action);
        }

        if ($severity = trim((string) $request->input('severity', ''))) {
            if (in_array($severity, ['info', 'success', 'warning', 'danger'], true)) {
                $query->where('severity', $severity);
            }
        }

        if ($userId = $request->input('user_id')) {
            if (is_numeric($userId)) {
                $query->where('user_id', (int) $userId);
            }
        }

        if ($from = trim((string) $request->input('from', ''))) {
            $query->whereDate('created_at', '>=', $from);
        }

        if ($to = trim((string) $request->input('to', ''))) {
            $query->whereDate('created_at', '<=', $to);
        }

        return $query;
    }
}
