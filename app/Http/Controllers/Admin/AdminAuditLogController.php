<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\OptionsGeneral;
use App\Models\User;
use App\Support\AuditLogger;
use App\Support\PanelOptions;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminAuditLogController extends Controller
{
    public function index(Request $request)
    {
        $general = $this->getGeneral();
        $this->maybeAutoPrune($general);

        $retentionDays = (int) ($general?->audit_log_retention_days ?? 90);
        $autoPrune = (bool) ($general?->audit_log_auto_prune ?? true);
        $lastPrunedAt = $general?->audit_log_last_pruned_at;

        $query = $this->filteredQuery($request);
        $logs = $query->orderByDesc('created_at')->orderByDesc('id')->paginate(30)->withQueryString();
        $users = User::query()->orderBy('name')->get(['id', 'name', 'email']);
        $actions = AuditLog::query()->select('action')->distinct()->orderBy('action')->pluck('action');

        $cronSnippet = '* * * * * php ' . base_path('artisan') . ' schedule:run >> /dev/null 2>&1';
        $sqlDays = max(7, min(3650, $retentionDays));
        $sqlEventSnippet = "CREATE EVENT IF NOT EXISTS purge_centralcorp_audit_logs\n"
            . "ON SCHEDULE EVERY 1 DAY\n"
            . "DO DELETE FROM audit_logs WHERE created_at < DATE_SUB(NOW(), INTERVAL {$sqlDays} DAY);";

        return view('admin.audit-logs.index', compact(
            'logs',
            'users',
            'actions',
            'retentionDays',
            'autoPrune',
            'lastPrunedAt',
            'cronSnippet',
            'sqlEventSnippet'
        ));
    }

    public function updateRetention(Request $request)
    {
        $validated = $request->validate([
            'audit_log_retention_days' => 'required|integer|min:7|max:3650',
            'audit_log_auto_prune' => 'nullable|boolean',
        ]);

        $general = $this->getGeneral();
        if ($general) {
            $general->forceFill([
                'audit_log_retention_days' => (int) $validated['audit_log_retention_days'],
                'audit_log_auto_prune' => $request->boolean('audit_log_auto_prune'),
            ])->save();
        }

        AuditLogger::log(
            'audit_logs.retention_updated',
            'Updated audit log retention settings',
            'options_general',
            $general?->id,
            [
                'days' => (int) $validated['audit_log_retention_days'],
                'auto_prune' => $request->boolean('audit_log_auto_prune'),
            ],
            'info'
        );

        return redirect()->route('admin.audit-logs')->with('success', __('messages.audit_logs.retention_saved'));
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
        $general = $this->getGeneral();
        $defaultDays = (int) ($general?->audit_log_retention_days ?? 90);
        $days = max(7, min(3650, (int) $request->input('days', $defaultDays)));
        $deleted = AuditLog::query()->where('created_at', '<', now()->subDays($days))->delete();

        if ($general) {
            $general->forceFill(['audit_log_last_pruned_at' => now()])->save();
        }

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

    private function maybeAutoPrune(?OptionsGeneral $general): void
    {
        if (!$general || !$general->audit_log_auto_prune) {
            return;
        }
        $last = $general->audit_log_last_pruned_at;
        if ($last && $last->gt(now()->subDay())) {
            return;
        }

        $days = max(7, min(3650, (int) ($general->audit_log_retention_days ?? 90)));
        AuditLog::query()->where('created_at', '<', now()->subDays($days))->delete();
        $general->forceFill(['audit_log_last_pruned_at' => now()])->save();
    }

    private function getGeneral(): ?OptionsGeneral
    {
        if (!Schema::hasTable('options_general') || !Schema::hasColumn('options_general', 'audit_log_retention_days')) {
            return null;
        }

        return PanelOptions::general();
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
