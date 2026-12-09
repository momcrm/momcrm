<?php

use App\Http\Middleware\AddRequestContext;
use App\Http\Middleware\HandleAppearance;
use App\Http\Middleware\HandleInertiaRequests;
use App\Installation\CopyFromMysqlCommand;
use App\Installation\InstallCommand;
use App\Portal\PortalAuth;
use App\Release\UpdateCommand;
use App\Team\Middleware\EnsureCurrentTeam;
use App\Team\Middleware\KeepSuspendedTeamReadOnly;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
    )
    ->withCommands([InstallCommand::class, CopyFromMysqlCommand::class, UpdateCommand::class])
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->encryptCookies(except: ['appearance', 'sidebar_state']);

        // A customer's contact who opens a staff page goes to the portal's home.
        $middleware->redirectGuestsTo(fn (): string => PortalAuth::isSignedInAsContact() ? route('home') : route('login'));

        $middleware->web(append: [
            HandleAppearance::class,
            EnsureCurrentTeam::class,
            KeepSuspendedTeamReadOnly::class,
            AddRequestContext::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
