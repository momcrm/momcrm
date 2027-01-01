<?php

namespace App\Providers;

use App\Auth\ConfirmationMethods;
use App\Auth\Controllers\ShowContinueController;
use App\Auth\SameAnswerForUnknownAddress;
use App\Shared\Types;
use App\User\Actions\ResetUserPassword;
use App\User\UserEloquentModel;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Laravel\Fortify\Contracts\FailedPasswordResetLinkRequestResponse;
use Laravel\Fortify\Fortify;

class FortifyServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(FailedPasswordResetLinkRequestResponse::class, SameAnswerForUnknownAddress::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureActions();
        $this->configureViews();
        $this->configureRateLimiting();
    }

    /**
     * Configure Fortify actions.
     */
    private function configureActions(): void
    {
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);
        Fortify::confirmPasswordsUsing(ConfirmationMethods::passwordConfirms(...));
    }

    /**
     * Configure Fortify views.
     */
    private function configureViews(): void
    {
        // Sign-up and log-in share one email-first page, as in Notion; /register is our own route.
        Fortify::loginView(fn (Request $request) => ShowContinueController::render($request, ShowContinueController::MODE_LOG_IN));

        Fortify::resetPasswordView(fn (Request $request) => Inertia::render('auth/reset-password', [
            'email' => $request->email,
            'token' => $request->route('token'),
            'passwordRules' => Password::defaults()->toPasswordRulesString(),
        ]));

        Fortify::requestPasswordResetLinkView(fn (Request $request) => Inertia::render('auth/forgot-password', [
            'status' => $request->session()->get('status'),
        ]));

        Fortify::verifyEmailView(fn (Request $request) => Inertia::render('auth/verify-email', [
            'status' => $request->session()->get('status'),
        ]));

        Fortify::twoFactorChallengeView(fn () => Inertia::render('auth/two-factor-challenge'));

        Fortify::confirmPasswordView(function (Request $request) {
            /** @var UserEloquentModel $user */
            $user = $request->user();

            return Inertia::render('auth/confirm-password', [
                'methods' => ConfirmationMethods::for($user)->toArray(),
                'email' => $user->email,
                'continueTo' => $request->session()->get('url.intended', route('dashboard')),
            ]);
        });
    }

    /**
     * Configure rate limiting.
     */
    private function configureRateLimiting(): void
    {
        RateLimiter::for('two-factor', function (Request $request) {
            return Limit::perMinute(5)->by($request->session()->get('login.id'));
        });

        // The limit per sender covers every email address they try, so trying
        // one password on many accounts is stopped too. It leaves room for an
        // office whose people share one IP address.
        // Someone signed in could otherwise try codes at the account's
        // authenticator app, or its recovery codes, for as long as they like.
        RateLimiter::for('confirm-with-authenticator', function (Request $request) {
            $userId = Types::string($request->user()?->getAuthIdentifier());

            return [
                Limit::perMinute(5)->by('minute|'.$userId),
                Limit::perHour(30)->by('hour|'.$userId),
            ];
        });

        // Enough for a day's work, too few to copy out every secret at once.
        // Company secrets and environment variables count together.
        RateLimiter::for('reveal-secret', function (Request $request) {
            $userId = Types::string($request->user()?->getAuthIdentifier());

            return [
                Limit::perMinute(10)->by('minute|'.$userId),
                Limit::perHour(60)->by('hour|'.$userId),
            ];
        });

        RateLimiter::for('login', function (Request $request) {
            $throttleKey = Str::transliterate(Str::lower($request->string(Fortify::username())->toString()).'|'.$request->ip());

            return [
                Limit::perMinute(5)->by($throttleKey),
                Limit::perMinute(20)->by('ip|'.$request->ip()),
            ];
        });

        // Someone signed in is sent codes at their own address, whatever the
        // request says. Each address is limited per sender, so a stranger
        // asking for codes doesn't use up the tries of the person they are
        // for; CreateEmailCode caps what an address is sent in an hour.
        RateLimiter::for('email-code-send', function (Request $request) {
            $email = $request->user()->email ?? $request->input('email') ?? $request->session()->get('auth.pending_email');
            $email = Str::transliterate(Str::lower(is_string($email) ? $email : ''));

            return [
                Limit::perMinute(3)->by('email|'.$email.'|'.$request->ip()),
                Limit::perMinute(10)->by('ip|'.$request->ip()),
            ];
        });

        RateLimiter::for('email-code-verify', function (Request $request) {
            return Limit::perMinute(10)->by($request->session()->getId().'|'.$request->ip());
        });

        RateLimiter::for('passkeys', function (Request $request) {
            return Limit::perMinute(10)->by(
                ($request->string('credential.id')->toString() ?: $request->session()->getId()).'|'.$request->ip(),
            );
        });
    }
}
