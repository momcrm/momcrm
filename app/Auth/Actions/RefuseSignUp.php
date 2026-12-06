<?php

declare(strict_types=1);

namespace App\Auth\Actions;

use App\Auth\AuthSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Turns away someone who proved an address that may not make an account on
 * this invite-only MomCRM: forgets the address and any Google or Microsoft
 * account waiting to be linked, then tells them on the log-in page how to get
 * an invitation. No account or team is made.
 */
final class RefuseSignUp
{
    public static function andRedirect(Request $request): RedirectResponse
    {
        $request->session()->forget([
            AuthSession::VERIFIED_EMAIL,
            AuthSession::SUGGESTED_NAME,
            AuthSession::PENDING_SOCIAL,
        ]);

        $request->session()->flash(AuthSession::SIGN_UP_REFUSED, self::message());

        return to_route('login');
    }

    public static function message(): string
    {
        return __("This MomCRM is invite-only, so you'll need an invitation to join. Ask your team's owner to invite you, then sign up with the email address the invitation was sent to.");
    }
}
