<?php

use App\Http\Middleware\AddSecurityHeaders;
use App\Http\Middleware\EndIdleSession;
use App\Http\Middleware\EnsureAccountIsActive;
use App\Http\Middleware\EnsurePasswordIsOwn;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Online, the host receives the secure (https) request and passes it on to the app.
        // Trusting the host lets the app know the visitor's real address and that the page is secure.
        $middleware->trustProxies(at: '*');

        // Changing a password logs the person out everywhere else.
        $middleware->authenticateSessions();

        // A short name for the routes.
        $middleware->alias(['own-password' => EnsurePasswordIsOwn::class]);

        $middleware->web(append: [EnsureAccountIsActive::class, EndIdleSession::class, AddSecurityHeaders::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
