<?php

namespace App\Http\Controllers;

use App\Support\DotenvEditor;
use App\Support\LauncherCache;
use App\Support\PanelOptions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;

class AdminConfigController extends Controller
{
    public function show()
    {
        $options = PanelOptions::general();

        return view('admin.config', compact('options'));
    }

    public function update(Request $request)
    {
        $options = PanelOptions::general();
        $authMode = $request->input('auth_mode', $options->auth_mode ?: 'azuriom');
        $requiresAzuriom = in_array($authMode, ['azuriom', 'both'], true);

        $validated = $request->validate([
            'app_name' => 'required|string|max:255',
            'auth_mode' => 'nullable|in:azuriom,microsoft,both',
            'microsoft_client_id' => 'nullable|string|max:255',
            'news_source' => 'nullable|in:panel,azuriom,both',
            'azuriom_url' => [$requiresAzuriom ? 'required' : 'nullable', 'url', 'regex:/^https?:\/\//i', 'max:255'],
            'azuriom_api_key' => ($requiresAzuriom ? 'required' : 'nullable') . '|string|max:255',
        ]);

        $options->fill([
            'auth_mode' => $validated['auth_mode'] ?? $authMode,
            'microsoft_client_id' => !empty($validated['microsoft_client_id']) ? trim($validated['microsoft_client_id']) : null,
            'news_source' => $validated['news_source'] ?? ($options->news_source ?: 'azuriom'),
            'azuriom_url' => $validated['azuriom_url'] ?? $options->azuriom_url,
            'azuriom_api_key' => $validated['azuriom_api_key'] ?? $options->azuriom_api_key,
        ])->save();

        if ($validated['app_name'] !== config('app.name')) {
            DotenvEditor::updateFile(base_path('.env'), [
                'APP_NAME' => $validated['app_name'],
            ]);
            Artisan::call('config:clear');
        }

        LauncherCache::flushMetadata();

        return redirect()->route('admin.config')->with('success', __('messages.flash.config_updated'));
    }
}
