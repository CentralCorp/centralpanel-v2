<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $supported = config('app.supported_locales', ['en', 'fr', 'es', 'de', 'ru']);
        $candidate = session('locale') ?: $request->cookie('cc_locale');
        if (is_string($candidate) && in_array($candidate, $supported, true)) {
            app()->setLocale($candidate);
        }

        return $next($request);
    }
}
