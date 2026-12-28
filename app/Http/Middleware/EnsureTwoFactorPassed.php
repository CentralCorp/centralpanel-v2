<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureTwoFactorPassed
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (!$user) {
            return $next($request);
        }

        // Allow profile 2FA setup routes and logout without infinite redirects
        if (
            $request->routeIs('admin.profile*')
            || $request->routeIs('two-factor.*')
            || $request->routeIs('logout')
            || $request->routeIs('lang.switch')
        ) {
            // Still require passing challenge if 2FA is already enabled!
            if (
                $request->routeIs('admin.profile*')
                && $user->hasTwoFactorEnabled()
                && (int) $request->session()->get('two_factor_passed_user_id') !== (int) $user->id
            ) {
                return redirect()->route('two-factor.challenge');
            }

            return $next($request);
        }

        // 1. User has 2FA enabled: must verify current session with TOTP/recovery code
        if (
            $user->hasTwoFactorEnabled()
            && (int) $request->session()->get('two_factor_passed_user_id') !== (int) $user->id
        ) {
            if ($request->expectsJson()) {
                return response()->json(['message' => __('messages.two_factor.challenge_required')], 403);
            }

            return redirect()->route('two-factor.challenge');
        }

        // 2. Admin forced 2FA for this user, but they haven't configured it yet
        if ($user->isTwoFactorRequired() && !$user->hasTwoFactorEnabled()) {
            if ($request->expectsJson()) {
                return response()->json(['message' => __('messages.two_factor.setup_required_flash')], 403);
            }

            return redirect()->route('admin.profile')
                ->with('warning', __('messages.two_factor.setup_required_flash'));
        }

        return $next($request);
    }
}
