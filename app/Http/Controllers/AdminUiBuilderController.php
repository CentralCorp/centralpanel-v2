<?php

namespace App\Http\Controllers;

use App\Support\LauncherCache;
use App\Support\LauncherLayout;
use App\Support\PanelOptions;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use InvalidArgumentException;

class AdminUiBuilderController extends Controller
{
    public function index()
    {
        $ui = PanelOptions::ui();
        $accentColor = $ui->accent_color ?: '#00bd7a';
        $layout = $ui->launcher_layout_json
            ? LauncherLayout::normalize($ui->launcher_layout_json, $accentColor, (string) ($ui->splash ?? ''), (string) ($ui->splash_author ?? ''))
            : LauncherLayout::normalize(LauncherLayout::defaultPreset($accentColor), $accentColor, (string) ($ui->splash ?? ''), (string) ($ui->splash_author ?? ''));

        $presets = LauncherLayout::builtinPresets($accentColor);
        $allowedFonts = LauncherLayout::ALLOWED_FONTS;
        $allowedIcons = LauncherLayout::ALLOWED_ICONS;
        $general = PanelOptions::general();
        $authMode = in_array($general?->auth_mode, ['azuriom', 'microsoft', 'both'], true)
            ? $general->auth_mode
            : 'azuriom';

        return view('admin.ui-builder', compact(
            'layout',
            'presets',
            'allowedFonts',
            'allowedIcons',
            'authMode'
        ));
    }

    public function save(Request $request): JsonResponse
    {
        $rawLayout = $request->input('layout');

        if (is_string($rawLayout)) {
            if (strlen($rawLayout) > LauncherLayout::MAX_JSON_BYTES) {
                return response()->json([
                    'status' => 'error',
                    'message' => __('messages.ui_builder.error_too_large'),
                ], 422);
            }
            $decoded = json_decode($rawLayout, true);
            if (!is_array($decoded)) {
                return response()->json([
                    'status' => 'error',
                    'message' => __('messages.ui_builder.error_invalid_json'),
                ], 422);
            }
            $payload = $decoded;
        } elseif (is_array($rawLayout)) {
            $encoded = json_encode($rawLayout);
            if ($encoded === false || strlen($encoded) > LauncherLayout::MAX_JSON_BYTES) {
                return response()->json([
                    'status' => 'error',
                    'message' => __('messages.ui_builder.error_too_large'),
                ], 422);
            }
            $payload = $rawLayout;
        } else {
            return response()->json([
                'status' => 'error',
                'message' => __('messages.ui_builder.error_invalid_json'),
            ], 422);
        }

        $ui = PanelOptions::ui();
        $normalized = LauncherLayout::normalize(
            $payload,
            $ui->accent_color ?: '#00bd7a',
            (string) ($ui->splash ?? ''),
            (string) ($ui->splash_author ?? '')
        );

        $ui->launcher_layout_json = LauncherLayout::encode($normalized);
        if (!empty($normalized['theme']['accent_color']) && preg_match('/^#[0-9a-fA-F]{6}$/', $normalized['theme']['accent_color'])) {
            $ui->accent_color = $normalized['theme']['accent_color'];
        }
        $ui->splash = (string) ($normalized['theme']['splash'] ?? '');
        $ui->splash_author = (string) ($normalized['theme']['splash_author'] ?? '');
        $ui->save();

        LauncherCache::flushMetadata();

        return response()->json([
            'status' => 'ok',
            'message' => __('messages.ui_builder.flash_saved'),
            'layout' => $normalized,
        ]);
    }

    public function reset(): JsonResponse
    {
        $ui = PanelOptions::ui();
        $accentColor = $ui->accent_color ?: '#00bd7a';
        $default = LauncherLayout::defaultPreset($accentColor);

        $ui->launcher_layout_json = null;
        $ui->save();

        LauncherCache::flushMetadata();

        return response()->json([
            'status' => 'ok',
            'message' => __('messages.ui_builder.flash_reset'),
            'layout' => $default,
        ]);
    }

    public function export(): Response
    {
        $ui = PanelOptions::ui();
        $accentColor = $ui->accent_color ?: '#00bd7a';
        $layout = $ui->launcher_layout_json
            ? LauncherLayout::normalize($ui->launcher_layout_json, $accentColor, (string) ($ui->splash ?? ''), (string) ($ui->splash_author ?? ''))
            : LauncherLayout::normalize(LauncherLayout::defaultPreset($accentColor), $accentColor, (string) ($ui->splash ?? ''), (string) ($ui->splash_author ?? ''));

        $payload = LauncherLayout::exportPayload($layout);
        $slug = preg_replace('/[^a-z0-9_-]+/i', '-', strtolower($layout['preset_name'] ?? 'preset')) ?: 'preset';
        $filename = 'centralcorp-ui-preset-' . trim($slug, '-') . '.json';

        return response(
            json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            200,
            [
                'Content-Type' => 'application/json; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            ]
        );
    }

    public function import(Request $request): JsonResponse
    {
        $rawJson = '';

        if ($request->hasFile('preset_file')) {
            $file = $request->file('preset_file');
            if (!$file->isValid() || $file->getSize() > LauncherLayout::MAX_JSON_BYTES) {
                return response()->json([
                    'status' => 'error',
                    'message' => __('messages.ui_builder.error_too_large'),
                ], 422);
            }
            $rawJson = (string) file_get_contents($file->getRealPath());
        } else {
            $rawJson = (string) $request->input('preset_json', '');
        }

        $ui = PanelOptions::ui();

        try {
            $normalized = LauncherLayout::validateImportJson($rawJson, $ui->accent_color ?: '#00bd7a');
        } catch (InvalidArgumentException $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], 422);
        }

        $ui->launcher_layout_json = LauncherLayout::encode($normalized);
        if (!empty($normalized['theme']['accent_color']) && preg_match('/^#[0-9a-fA-F]{6}$/', $normalized['theme']['accent_color'])) {
            $ui->accent_color = $normalized['theme']['accent_color'];
        }
        if (array_key_exists('splash', $normalized['theme'] ?? [])) {
            $ui->splash = (string) ($normalized['theme']['splash'] ?? '');
        }
        if (array_key_exists('splash_author', $normalized['theme'] ?? [])) {
            $ui->splash_author = (string) ($normalized['theme']['splash_author'] ?? '');
        }
        $ui->save();

        LauncherCache::flushMetadata();

        return response()->json([
            'status' => 'ok',
            'message' => __('messages.ui_builder.flash_imported'),
            'layout' => $normalized,
        ]);
    }
}
