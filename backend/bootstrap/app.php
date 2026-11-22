<?php

use App\Http\Middleware\RoleMiddleware;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Auth\Middleware\Authenticate;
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
        // Usage: ->middleware('role:admin') or ->middleware('role:admin,caissier')
        $middleware->alias([
            'role' => RoleMiddleware::class,
        ]);

        // API-only app: never redirect unauthenticated requests to a missing /login route.
        Authenticate::redirectUsing(fn (Request $request) => null);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // The SPA always expects JSON from /api/*, even for auth errors.
        $exceptions->shouldRenderJsonWhen(fn (Request $request): bool => $request->is('api/*'));

        $exceptions->render(function (AuthenticationException $exception, Request $request) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        });
    })->create();
