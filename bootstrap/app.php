<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Reject blocked IPs before any other application middleware runs
        // (Requirement 23.6 / 27).
        $middleware->prepend(\App\Http\Middleware\BlockBlacklistedIp::class);

        $middleware->append(\App\Http\Middleware\IdentifyTenant::class);

        $middleware->alias([
            'identify.tenant' => \App\Http\Middleware\IdentifyTenant::class,
            'block.ip' => \App\Http\Middleware\BlockBlacklistedIp::class,
            'feature' => \App\Http\Middleware\EnsureFeatureEnabled::class,
            'role' => \App\Http\Middleware\RoleMiddleware::class,
            'tenant.access' => \App\Http\Middleware\EnsureTenantAccess::class,
            'storage.quota' => \App\Http\Middleware\EnforceStorageQuota::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Disable the Ignition-style exception renderer that crashes on
        // PHP 8.5 due to array destructuring in markdown.blade.php.
        // Fall back to simple JSON/HTML error responses.
        $exceptions->shouldRenderJsonWhen(function ($request) {
            return $request->expectsJson();
        });
    })->create();
