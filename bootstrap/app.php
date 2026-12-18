<?php

use App\Http\Middleware\RoleMiddleware;
use App\Http\Middleware\SecurityHeadersMiddleware;
use App\Models\Role;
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
        $middleware->append(SecurityHeadersMiddleware::class);

        if ($proxies = env('TRUSTED_PROXIES')) {
            $middleware->trustProxies(at: $proxies);
        }

        $middleware->alias([
            'role' => RoleMiddleware::class,
        ]);

        $middleware->redirectGuestsTo('/login');

        $middleware->redirectUsersTo(function ($request) {
            $user = $request->user();

            if (! $user) {
                return '/login';
            }

            return match ($user->role?->slug) {
                Role::SUPER_ADMIN     => '/super-admin/dashboard',
                Role::ADMIN           => '/admin/dashboard',
                Role::WEDDING_PLANNER => '/wedding-planner/dashboard',
                Role::CUSTOMER        => '/customer/dashboard',
                default               => '/',
            };
        });
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
