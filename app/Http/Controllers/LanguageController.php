<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class LanguageController extends Controller
{
    /**
     * Switch the application language.
     *
     * @param string $locale
     * @return \Illuminate\Http\RedirectResponse
     */
    public function switch($locale)
    {
        $supported = config('app.supported_locales', ['en', 'fr', 'es', 'de', 'ru']);
        $code = strtolower((string) $locale);
        if (in_array($code, $supported, true)) {
            session(['locale' => $code]);
            cookie()->queue(cookie('cc_locale', $code, 60 * 24 * 365, '/', null, null, true, false, 'lax'));
        }
        return redirect()->back();
    }
}
