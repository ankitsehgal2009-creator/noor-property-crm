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
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => \App\Http\Middleware\Role::class,
            'active' => \App\Http\Middleware\EnsureActive::class,
            'ext' => \App\Http\Middleware\ExtAuth::class,
        ]);
        $middleware->web(append: [\App\Http\Middleware\SetLocale::class]);
        $middleware->validateCsrfTokens(except: ['webhooks/*', 'mcp']);
        $middleware->redirectGuestsTo('/login');
        $middleware->redirectUsersTo('/app');
        $middleware->trustProxies(at: '*');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
