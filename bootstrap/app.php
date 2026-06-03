<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Log;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            \App\Http\Middleware\HandleInertiaRequests::class,
            \App\Http\Middleware\SetCurrentOrganization::class,
        ]);

        $middleware->validateCsrfTokens(except: [
            'payments/webhook',
            'subscriptions/webhook',
        ]);
        
        $middleware->alias([
            'role' => \App\Http\Middleware\RoleMiddleware::class,
            'subscription' => \App\Http\Middleware\SubscriptionMiddleware::class,
        ]);

        $middleware->redirectTo(
            guests: '/login',
            users: '/role.redirect'
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (TokenMismatchException $e, Request $request) {
            Log::warning('security.csrf_token_mismatch', [
                'path' => $request->path(),
                'method' => $request->method(),
                'ip' => $request->ip(),
                'expects_json' => $request->expectsJson(),
            ]);

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Your secure session expired. Refresh the page and try again.',
                ], 419);
            }

            return redirect()
                ->route('login')
                ->with('error', 'Your secure session expired. Please sign in again.');
        });
    })->create();
