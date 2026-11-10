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
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias([
            'role' => \App\Http\Middleware\EnsureUserHasRole::class,
        ]);
        $middleware->web(append: [
            \App\Http\Middleware\SecurityHeaders::class,
            \App\Http\Middleware\CheckPasswordExpired::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->render(function (\Illuminate\Http\Exceptions\ThrottleRequestsException $e, \Illuminate\Http\Request $request) {
            if (! $request->expectsJson() && ($request->is('login') || $request->is('forgot-password') || $request->is('reset-password'))) {
                $seconds = $e->getHeaders()['Retry-After'] ?? 60;
                return back()
                    ->withErrors([
                        'email' => __('Too many attempts. Please try again in :seconds seconds.', ['seconds' => $seconds]),
                    ])
                    ->withInput($request->only('email'));
            }
        });
    })->create();
