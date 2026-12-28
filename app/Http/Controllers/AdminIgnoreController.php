<?php

namespace App\Http\Controllers;

use App\Models\OptionsIgnore;
use App\Support\ActiveInstance;
use App\Support\LauncherCache;
use Illuminate\Http\Request;

class AdminIgnoreController extends Controller
{
    public function index()
    {
        $activeInstance = ActiveInstance::current();

        $folders = OptionsIgnore::query()
            ->where(function ($q) use ($activeInstance) {
                $q->where('instance_id', $activeInstance->id)
                    ->orWhereNull('instance_id');
            })
            ->orderByRaw('CASE WHEN instance_id IS NULL THEN 0 ELSE 1 END')
            ->orderBy('folder_name')
            ->get();

        return view('admin.ignore', compact('folders', 'activeInstance'));
    }

    public function browse(Request $request)
    {
        $activeInstance = ActiveInstance::current();
        $rootPath = $activeInstance->resolvedStoragePath();

        if (!is_dir($rootPath)) {
            return response()->json([
                'path' => '',
                'parent' => null,
                'entries' => [],
            ]);
        }

        $rootReal = realpath($rootPath);
        if ($rootReal === false) {
            return response()->json(['message' => __('messages.ignore.browser_load_failed')], 500);
        }

        $rawPath = str_replace('\\', '/', (string) $request->query('path', ''));
        $rawPath = trim($rawPath, " \t\n\r\0\x0B/");

        if ($rawPath !== '' && (str_contains($rawPath, "\0") || str_contains($rawPath, '..'))) {
            return response()->json(['message' => __('messages.ignore.browser_load_failed')], 400);
        }

        $targetPath = $rawPath === '' ? $rootReal : ($rootReal . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $rawPath));
        $targetReal = realpath($targetPath);

        if ($targetReal === false || !is_dir($targetReal)) {
            return response()->json(['message' => __('messages.ignore.browser_load_failed')], 404);
        }

        $rootPrefix = rtrim($rootReal, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        if ($targetReal !== $rootReal && !str_starts_with($targetReal, $rootPrefix)) {
            return response()->json(['message' => __('messages.ignore.browser_load_failed')], 403);
        }

        $ignoredRows = OptionsIgnore::query()
            ->where(function ($q) use ($activeInstance) {
                $q->where('instance_id', $activeInstance->id)
                    ->orWhereNull('instance_id');
            })
            ->get();

        $ignoredByPath = [];
        foreach ($ignoredRows as $row) {
            $norm = trim(str_replace('\\', '/', (string) $row->folder_name), '/');
            if ($norm === '') {
                continue;
            }
            if (!isset($ignoredByPath[$norm]) || $row->instance_id !== null) {
                $ignoredByPath[$norm] = [
                    'id' => (int) $row->id,
                    'scope' => $row->instance_id === null ? 'global' : 'instance',
                ];
            }
        }

        $items = @scandir($targetReal) ?: [];
        $dirs = [];
        $files = [];

        foreach ($items as $name) {
            if ($name === '.' || $name === '..') {
                continue;
            }
            $full = $targetReal . DIRECTORY_SEPARATOR . $name;
            $rel = $rawPath === '' ? $name : ($rawPath . '/' . $name);
            $isDir = is_dir($full);
            $match = $ignoredByPath[$rel] ?? null;

            $entry = [
                'name' => $name,
                'path' => $rel,
                'type' => $isDir ? 'dir' : 'file',
                'size' => $isDir ? null : (@filesize($full) ?: 0),
                'ignored' => $match !== null,
                'ignore_id' => $match['id'] ?? null,
                'ignore_scope' => $match['scope'] ?? null,
            ];

            if ($isDir) {
                $dirs[] = $entry;
            } else {
                $files[] = $entry;
            }
        }

        usort($dirs, static fn (array $a, array $b): int => strcasecmp($a['name'], $b['name']));
        usort($files, static fn (array $a, array $b): int => strcasecmp($a['name'], $b['name']));

        $parent = null;
        if ($rawPath !== '') {
            $pos = strrpos($rawPath, '/');
            $parent = $pos === false ? '' : substr($rawPath, 0, $pos);
        }

        return response()->json([
            'path' => $rawPath,
            'parent' => $parent,
            'entries' => array_merge($dirs, $files),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'ignored_folders' => 'nullable|string|max:2000',
            'scope' => 'nullable|in:instance,global',
        ]);

        $activeInstance = ActiveInstance::current();
        $instanceId = ($validated['scope'] ?? 'instance') === 'global' ? null : $activeInstance->id;

        $folders = collect(explode(',', $validated['ignored_folders'] ?? ''))
            ->map(fn ($folder) => trim(str_replace('\\', '/', $folder), " \t\n\r\0\x0B/"))
            ->filter(fn ($folder) => $folder !== '' && !str_contains($folder, '..'))
            ->unique();

        $created = [];
        foreach ($folders as $folder) {
            $record = OptionsIgnore::firstOrCreate([
                'instance_id' => $instanceId,
                'folder_name' => $folder,
            ]);
            $created[] = [
                'id' => (int) $record->id,
                'folder_name' => $record->folder_name,
                'scope' => $record->instance_id === null ? 'global' : 'instance',
            ];
        }

        LauncherCache::flush();

        if ($request->expectsJson()) {
            return response()->json([
                'message' => __('messages.flash.ignore_updated'),
                'items' => $created,
            ]);
        }

        return redirect()->route('admin.ignore')->with('success', __('messages.flash.ignore_updated'));
    }

    public function destroyFolder(Request $request, $id)
    {
        OptionsIgnore::findOrFail($id)->delete();
        LauncherCache::flush();

        if ($request->expectsJson()) {
            return response()->json([
                'message' => __('messages.flash.ignore_deleted'),
                'deleted_id' => (int) $id,
            ]);
        }

        return redirect()->route('admin.ignore')->with('success', __('messages.flash.ignore_deleted'));
    }
}
