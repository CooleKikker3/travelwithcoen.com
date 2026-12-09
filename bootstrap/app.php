<?php

use App\Http\Middleware\ComingSoon;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SetLocale;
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
        $middleware->alias(['locale' => SetLocale::class, 'coming-soon' => ComingSoon::class]);
        $middleware->web(append: [SecurityHeaders::class]);
        // Device ingest and the Android app authenticate with a bearer token instead of a session.
        $middleware->validateCsrfTokens(except: ['api/tracking', 'api/app/*']);
        // The device time zone for the CMS is set by JavaScript (admin-drafts.js), so it is not encrypted.
        $middleware->encryptCookies(except: ['tz']);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
