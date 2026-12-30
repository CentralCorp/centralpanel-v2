<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->append(\App\Http\Middleware\SecurityHeaders::class);
        $middleware->append(\App\Http\Middleware\EnsurePanelInstalled::class);

        $middleware->validateCsrfTokens(except: [
            'utils/auth/microsoft/*',
            'utils/auth-guard/*',
            'utils/logs',
        ]);

        $middleware->alias([
            'player.api' => \App\Http\Middleware\AuthenticatePlayerApiToken::class,
            'perm' => \App\Http\Middleware\RequirePermission::class,
            '2fa' => \App\Http\Middleware\EnsureTwoFactorPassed::class,
            'audit.admin' => \App\Http\Middleware\AuditAdminMutations::class,
        ]);

        $middleware->web(append: [
            \App\Http\Middleware\SetLocale::class,
            \App\Http\Middleware\SyncActiveInstanceDisk::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
