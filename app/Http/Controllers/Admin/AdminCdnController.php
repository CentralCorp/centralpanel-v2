<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Instance;
use App\Models\OptionsCdn;
use App\Services\CdnSyncService;
use App\Support\AuditLogger;
use App\Support\LauncherCache;
use App\Support\R2S3Client;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminCdnController extends Controller
{
    public function __construct(
        private readonly CdnSyncService $cdnService
    ) {
    }

    public function index()
    {
        $cfg = OptionsCdn::current();
        $instances = Instance::query()->orderBy('position')->orderBy('id')->get();
        $summaries = [];
        foreach ($instances as $inst) {
            try {
                $summaries[$inst->id] = $this->cdnService->instanceSummary($inst, $cfg);
            } catch (\Throwable) {
                $summaries[$inst->id] = ['local' => 0, 'synced' => 0, 'pending' => 0, 'orphans' => 0, 'synced_bytes' => 0];
            }
        }

        return view('admin.cdn', compact('cfg', 'instances', 'summaries'));
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'enabled' => 'nullable|boolean',
            'endpoint' => 'nullable|string|max:255',
            'bucket' => 'nullable|string|max:120',
            'region' => 'nullable|string|max:64',
            'access_key' => 'nullable|string|max:255',
            'secret_key' => 'nullable|string|max:255',
            'public_url' => 'nullable|string|max:255',
            'path_prefix' => 'nullable|string|max:120',
            'sync_mode' => 'required|in:packages_and_files,packages_only',
            'fallback_to_origin' => 'nullable|boolean',
            'use_path_style_endpoint' => 'nullable|boolean',
        ]);

        if (!empty($validated['endpoint'])) {
            try {
                R2S3Client::validateEndpointUrl($validated['endpoint']);
            } catch (\Throwable $e) {
                return back()->withInput()->withErrors(['endpoint' => $e->getMessage()]);
            }
        }

        if (!empty($validated['public_url'])) {
            $parsedPub = parse_url(trim($validated['public_url']));
            if (!is_array($parsedPub) || strtolower((string) ($parsedPub['scheme'] ?? '')) !== 'https' || empty($parsedPub['host'])) {
                return back()->withInput()->withErrors(['public_url' => __('messages.cdn.public_url_https_required')]);
            }
        }

        $cfg = OptionsCdn::current();
        $data = [
            'enabled' => $request->boolean('enabled'),
            'endpoint' => trim((string) ($validated['endpoint'] ?? '')),
            'bucket' => trim((string) ($validated['bucket'] ?? '')),
            'region' => trim((string) ($validated['region'] ?? 'auto')) ?: 'auto',
            'public_url' => rtrim(trim((string) ($validated['public_url'] ?? '')), '/'),
            'path_prefix' => trim(str_replace('\\', '/', (string) ($validated['path_prefix'] ?? '')), '/'),
            'sync_mode' => $validated['sync_mode'],
            'fallback_to_origin' => $request->boolean('fallback_to_origin'),
            'use_path_style_endpoint' => $request->boolean('use_path_style_endpoint'),
            'config_version' => (int) $cfg->config_version + 1,
        ];

        // Keep existing encrypted secrets if left blank
        if (trim((string) ($validated['access_key'] ?? '')) !== '') {
            $data['access_key'] = trim((string) $validated['access_key']);
        }
        if (trim((string) ($validated['secret_key'] ?? '')) !== '') {
            $data['secret_key'] = trim((string) $validated['secret_key']);
        }

        $cfg->fill($data)->save();
        LauncherCache::flushFiles();

        AuditLogger::log(
            'cdn.updated',
            'Updated Cloudflare R2 CDN configuration',
            'options_cdn',
            $cfg->id,
            ['enabled' => $cfg->enabled, 'bucket' => $cfg->bucket, 'sync_mode' => $cfg->sync_mode, 'fallback_to_origin' => $cfg->fallback_to_origin],
            'info'
        );

        return redirect()->route('admin.cdn')->with('success', __('messages.cdn.saved'));
    }

    public function test(): JsonResponse
    {
        try {
            $cfg = OptionsCdn::current();
            $this->cdnService->client($cfg)->testConnection($cfg->normalizedPrefix());
            $cfg->forceFill(['last_tested_at' => now()])->save();

            AuditLogger::log('cdn.tested', 'Cloudflare R2 CDN connection probe succeeded', 'options_cdn', $cfg->id, null, 'success');

            return response()->json([
                'status' => 'ok',
                'message' => __('messages.cdn.test_ok'),
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'status' => 'error',
                'message' => __('messages.cdn.test_failed', ['error' => $e->getMessage()]),
            ], 422);
        }
    }

    public function prepare(Instance $instance): JsonResponse
    {
        try {
            $cfg = OptionsCdn::current();
            $plan = $this->cdnService->prepareInstance($instance, $cfg);

            return response()->json([
                'status' => 'ok',
                'instance_id' => $instance->id,
                'instance_name' => $instance->name,
                'plan' => $plan,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    public function uploadBatch(Request $request, Instance $instance): JsonResponse
    {
        $validated = $request->validate([
            'items' => 'required|array|min:1|max:50',
            'items.*.kind' => 'required|in:file,package',
            'items.*.relative_path' => 'required|string|max:512',
        ]);

        try {
            $res = $this->cdnService->uploadBatch($instance, $validated['items']);

            return response()->json([
                'status' => empty($res['errors']) ? 'ok' : 'partial',
                'uploaded' => $res['uploaded'],
                'bytes' => $res['bytes'],
                'errors' => $res['errors'],
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    public function prune(Request $request, Instance $instance): JsonResponse
    {
        $validated = $request->validate([
            'ids' => 'nullable|array|max:50',
            'ids.*' => 'integer',
        ]);

        try {
            $res = $this->cdnService->pruneOrphans($instance, null, $validated['ids'] ?? null);

            AuditLogger::log(
                'cdn.pruned',
                "Pruned {$res['deleted']} orphaned R2 objects for instance '{$instance->slug}'",
                'instance',
                $instance->id,
                ['deleted' => $res['deleted'], 'errors' => count($res['errors'])],
                'info'
            );

            return response()->json([
                'status' => empty($res['errors']) ? 'ok' : 'partial',
                'deleted' => $res['deleted'],
                'errors' => $res['errors'],
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], 422);
        }
    }
}
