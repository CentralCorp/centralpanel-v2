<?php

namespace App\Http\Middleware;

use App\Support\AuditLogger;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequirePermission
{
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        $user = $request->user();

        if (!$user || !$user->hasPermission($permission)) {
            AuditLogger::log(
                'auth.forbidden',
                "Denied access to permission '{$permission}' on {$request->method()} /{$request->path()}",
                'permission',
                $permission,
                ['method' => $request->method(), 'path' => $request->path()],
                'warning',
                $user,
                null,
                $request
            );

            if ($request->expectsJson()) {
                return response()->json(['message' => __('messages.rbac.forbidden')], 403);
            }

            return response()->view('errors.403', ['permission' => $permission], 403);
        }

        return $next($request);
    }
}
