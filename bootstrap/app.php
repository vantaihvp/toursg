<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Enable Sanctum cookie-based (stateful) authentication for the first-party SPA.
        $middleware->statefulApi();

        // Honour X-Forwarded-* so the app builds https:// URLs when it sits
        // behind a tunnel/proxy (Cloudflare quick tunnel, ngrok, a load balancer).
        // Without this the page loads over https but asset URLs come out http,
        // and the browser blocks them as mixed content.
        $middleware->trustProxies(at: '*');

        // Route-level RBAC guard, e.g. ->middleware('role:admin').
        $middleware->alias([
            'role' => \App\Http\Middleware\EnsureUserHasRole::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*'),
        );
    })->create();
