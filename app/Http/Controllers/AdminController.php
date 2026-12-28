<?php

namespace App\Http\Controllers;

use App\Support\ActiveInstance;
use App\Support\LauncherCache;
use App\Support\PanelOptions;
use Illuminate\Http\Request;

class AdminController extends Controller
{
    public function updateGeneral(Request $request)
    {
        $validated = $request->validate([
            'mods_enabled' => 'nullable|boolean',
            'file_verification' => 'nullable|boolean',
            'embedded_java' => 'nullable|boolean',
            'game_folder_name' => 'required|string|max:100',
            'email_verified' => 'nullable|boolean',
            'min_ram' => 'required|integer|min:512|max:65536',
            'max_ram' => 'required|integer|min:512|max:65536|gte:min_ram',
        ]);

        $generalUpdate = [
            'game_folder_name' => $validated['game_folder_name'],
            'min_ram' => (int) $validated['min_ram'],
            'max_ram' => (int) $validated['max_ram'],
        ];
        foreach (['mods_enabled', 'file_verification', 'embedded_java', 'email_verified'] as $flag) {
            if ($request->has($flag)) {
                $generalUpdate[$flag] = $request->boolean($flag);
            }
        }
        PanelOptions::general()->update($generalUpdate);

        // Keep default RAM synced cleanly without clobbering per-instance Loader/Java flags
        $activeInstance = ActiveInstance::current();
        $instUpdate = [];
        foreach (['mods_enabled', 'file_verification', 'embedded_java'] as $flag) {
            if ($request->has($flag)) {
                $instUpdate[$flag] = $request->boolean($flag);
            }
        }
        if ($instUpdate !== []) {
            $activeInstance->update($instUpdate);
        }

        LauncherCache::flushMetadata();

        return redirect()->route('admin.general')->with('success', __('messages.flash.options_updated'));
    }

    public function general()
    {
        $options = PanelOptions::general();
        $activeInstance = ActiveInstance::current();

        return view('admin.general', compact('options', 'activeInstance'));
    }
}
