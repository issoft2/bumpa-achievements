<?php

use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // These routes live in routes/web.php per the assessment brief, but
        // they're a JSON API, not browser form submissions -- exempt them
        // from CSRF verification so they're callable with curl/Postman/etc.
        // without a CSRF token. (Automated tests never hit this: Laravel's
        // CSRF middleware already skips verification when APP_ENV=testing.)
        $middleware->validateCsrfTokens(except: [
            'users',
            'users/*',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // The achievements endpoint is JSON-only. Force a JSON 404 for an
        // unknown {user} instead of Laravel's default HTML 404 page, since
        // web routes don't otherwise know this route is API-shaped.
        $exceptions->render(function (ModelNotFoundException $e, $request) {
            if ($request->is('users/*')) {
                return response()->json(['message' => 'User not found.'], 404);
            }
        });
    })->create();
