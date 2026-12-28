<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PlayerLog;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminPlayerLogController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->query('q', ''));
        $source = trim((string) $request->query('source', ''));

        $query = PlayerLog::query()->orderByDesc('id');

        if ($search !== '') {
            $query->where(static function ($q) use ($search): void {
                $q->where('report_id', 'like', '%' . $search . '%')
                    ->orWhere('instance_slug', 'like', '%' . $search . '%')
                    ->orWhere('mc_version', 'like', '%' . $search . '%')
                    ->orWhere('loader', 'like', '%' . $search . '%');
            });
        }

        if (in_array($source, ['launcher', 'minecraft', 'combined'], true)) {
            $query->where('source', $source);
        }

        $logs = $query->paginate(20)->withQueryString();

        return view('admin.player-logs.index', compact('logs', 'search', 'source'));
    }

    public function show(PlayerLog $log)
    {
        return view('admin.player-logs.show', compact('log'));
    }

    public function download(PlayerLog $log): StreamedResponse
    {
        $filename = preg_replace('/[^A-Za-z0-9_-]/', '', $log->report_id) . '.log';

        return response()->streamDownload(static function () use ($log): void {
            echo $log->content;
        }, $filename, [
            'Content-Type' => 'text/plain; charset=utf-8',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function destroy(PlayerLog $log)
    {
        $log->delete();

        return redirect()->route('admin.player-logs')->with('success', __('messages.player_logs.deleted'));
    }

    public function prune(Request $request)
    {
        $validated = $request->validate([
            'days' => 'required|integer|min:1|max:3650',
        ]);

        $deleted = PlayerLog::query()
            ->where('created_at', '<', now()->subDays((int) $validated['days']))
            ->delete();

        return redirect()->route('admin.player-logs')->with('success', __('messages.player_logs.pruned', ['count' => $deleted]));
    }
}
