<?php

namespace App\Http\Middleware;

use App\Support\AuditLogger;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Automatically records state-changing admin requests (POST/PUT/PATCH/DELETE)
 * that aren't already logged with custom messages by dedicated controllers.
 */
class AuditAdminMutations
{
    private const SKIP_ROUTES = [
        'admin.users.add',
        'admin.users.update',
        'admin.users.delete',
        'admin.users.reset-2fa',
        'admin.panel-roles.store',
        'admin.panel-roles.update',
        'admin.panel-roles.destroy',
        'admin.profile.update',
        'admin.profile.2fa.enable',
        'admin.profile.2fa.disable',
        'admin.profile.2fa.recovery',
        'admin.audit-logs.prune',
        'admin.audit-logs.retention',
        'admin.cdn.update',
        'admin.cdn.test',
        'admin.cdn.prepare',
        'admin.cdn.upload-batch',
        'admin.cdn.prune',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (
            in_array($request->method(), ['POST', 'PUT', 'PATCH', 'DELETE'], true)
            && $request->user()
            && $response->getStatusCode() < 400
        ) {
            $routeName = (string) ($request->route()?->getName() ?? '');
            if ($routeName !== '' && in_array($routeName, self::SKIP_ROUTES, true)) {
                return $response;
            }

            $action = $routeName !== '' ? $routeName : strtolower($request->method()) . ':' . $request->path();
            $severity = $request->method() === 'DELETE' ? 'warning' : 'info';

            AuditLogger::log(
                $action,
                $request->method() . ' /' . ltrim($request->path(), '/'),
                'route',
                $routeName ?: null,
                [
                    'method' => $request->method(),
                    'path' => '/' . ltrim($request->path(), '/'),
                    'status' => $response->getStatusCode(),
                    'input_keys' => array_values(array_diff(array_keys($request->all()), ['_token', '_method', 'password', 'password_confirmation', 'current_password'])),
                ],
                $severity,
                $request->user(),
                null,
                $request
            );
        }

        return $response;
    }
}
