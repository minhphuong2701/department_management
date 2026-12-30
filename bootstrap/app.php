<?php

use App\Http\Middleware\EnsureAccountState;
use App\Http\Middleware\EnsureUserHasRole;
use App\Models\User;
use App\Services\Auth\AuthenticationService;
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
        $middleware->alias([
            'account.active' => EnsureAccountState::class,
            'role' => EnsureUserHasRole::class,
        ]);

        $middleware->redirectGuestsTo(static fn (): string => route('login'));

        $middleware->redirectUsersTo(static function (Request $request): string {
            $user = $request->user();

            if ($user instanceof User) {
                return app(AuthenticationService::class)->resolvePostLoginUrl($user);
            }

            return route('home');
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
