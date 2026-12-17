<?php

use Illuminate\Auth\AuthenticationException;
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
    ->withCommands()
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->statefulApi();
        $middleware->alias([
            'api.key' => \App\Http\Middleware\ApiKeyMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*'),
        );
        $exceptions->render(function (AuthenticationException $e, Request $request) {
            if ($request->is('api/*')) {
                $token = $request->bearerToken();
                if ($token) {
                    $hashed = hash('sha256', explode('|', $token, 2)[1] ?? $token);
                    $record = \DB::table('personal_access_tokens')->where('token', $hashed)->first();
                    if ($record && $record->expires_at && now()->gt($record->expires_at)) {
                        return response()->json(['success' => false, 'message' => 'Your session has expired. Please log in again.'], 401);
                    }
                }
                return response()->json(['success' => false, 'message' => 'Access denied. Please provide a valid authentication token to proceed.'], 401);
            }
        });
    })->create();
