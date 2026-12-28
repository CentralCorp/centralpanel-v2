<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Models\PlayerLog;
use App\Support\LauncherResponse;
use App\Support\LogAnonymizer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PlayerLogController extends Controller
{
    public const MAX_CONTENT_BYTES = 524288; // 512 KB

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'content' => 'required|string|max:' . self::MAX_CONTENT_BYTES,
            'source' => 'nullable|in:launcher,minecraft,combined',
            'instance_slug' => 'nullable|string|max:120',
            'launcher_version' => 'nullable|string|max:64',
            'mc_version' => 'nullable|string|max:64',
            'loader' => 'nullable|string|max:64',
            'os' => 'nullable|string|max:64',
        ]);

        // Defense-in-depth: always re-anonymize server-side (never store raw credentials/UUIDs/usernames)
        $sanitized = LogAnonymizer::sanitize($validated['content']);
        $trimmed = trim($sanitized);
        if ($trimmed === '') {
            return response()->json([
                'status' => 'error',
                'message' => __('messages.player_logs.empty_content'),
            ], 422, [], LauncherResponse::JSON_FLAGS);
        }

        // Guarantee unique human-readable ID
        $reportId = LogAnonymizer::generateReportId();
        $attempts = 0;
        while (PlayerLog::query()->where('report_id', $reportId)->exists() && $attempts < 10) {
            $reportId = LogAnonymizer::generateReportId();
            $attempts++;
        }

        $log = PlayerLog::query()->create([
            'report_id' => $reportId,
            'source' => $validated['source'] ?? 'combined',
            'instance_slug' => isset($validated['instance_slug']) ? substr(trim($validated['instance_slug']), 0, 120) : null,
            'launcher_version' => isset($validated['launcher_version']) ? substr(trim($validated['launcher_version']), 0, 64) : null,
            'mc_version' => isset($validated['mc_version']) ? substr(trim($validated['mc_version']), 0, 64) : null,
            'loader' => isset($validated['loader']) ? substr(trim($validated['loader']), 0, 64) : null,
            'os' => isset($validated['os']) ? substr(trim($validated['os']), 0, 64) : null,
            'content' => $sanitized,
            'size_bytes' => strlen($sanitized),
        ]);

        return response()->json([
            'status' => 'ok',
            'report_id' => $log->report_id,
            'created_at' => $log->created_at?->toIso8601String(),
        ], 201, [], LauncherResponse::JSON_FLAGS);
    }
}
