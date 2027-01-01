<?php

use App\Auth\Middleware\RequireRecentConfirmation;
use App\Http\Middleware\AddRequestContext;
use App\Http\Middleware\HandleAppearance;
use App\Http\Middleware\HandleInertiaRequests;
use App\Installation\CopyFromMysqlCommand;
use App\Installation\InstallCommand;
use App\Portal\PortalAuth;
use App\Portal\PortalSignIn;
use App\Release\UpdateCommand;
use App\Team\Middleware\EnsureCurrentTeam;
use App\Team\Middleware\KeepSuspendedTeamReadOnly;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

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

        // A trusted proxy is believed about who is asking and whether they
        // came over HTTPS, never about the app's own address. A visitor can
        // send X-Forwarded-Host, -Port and -Prefix through a proxy, and the
        // links in emails, such as a password reset, are built from the
        // address of the request that asked for them.
        $middleware->trustProxies(headers: Request::HEADER_X_FORWARDED_FOR | Request::HEADER_X_FORWARDED_PROTO);

        // A customer's contact who opens a staff page goes to the portal's home. A link in an
        // email a team sent its customer brings them to the team's own sign-in page.
        $middleware->redirectGuestsTo(fn (Request $request): string => PortalAuth::isSignedInAsContact() ? route('home') : PortalSignIn::urlForGuest($request));

        // Changing a password signs out every other browser: each session
        // keeps a hash of the password it was last used with.
        $middleware->authenticateSessions();

        // Takes the place of Laravel's, so the two-factor and passkey routes
        // Fortify registers ask for more than a password too.
        $middleware->alias(['password.confirm' => RequireRecentConfirmation::class]);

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

        // A form that is refused goes back with its errors and nothing else.
        // Laravel would also keep what was typed in the session for the next
        // page, which no page reads: Inertia keeps a form's values in the
        // browser. Left out, a mailbox password, an API token or a secret's
        // value someone typed is never written to the session store.
        $exceptions->render(function (ValidationException $exception, Request $request): ?RedirectResponse {
            if ($exception->response !== null || $request->is('api/*') || $request->expectsJson()) {
                return null;
            }

            $errorBag = $request->input('_error_bag');

            return redirect($exception->redirectTo ?? url()->previous())
                ->withErrors($exception->errors(), is_string($errorBag) ? $errorBag : $exception->errorBag);
        });
    })->create();
