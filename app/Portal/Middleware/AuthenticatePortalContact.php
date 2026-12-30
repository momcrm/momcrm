<?php

declare(strict_types=1);

namespace App\Portal\Middleware;

use App\Contact\ContactEloquentModel;
use App\Portal\PortalAccess;
use App\Portal\PortalAuth;
use App\Portal\PortalSession;
use App\Portal\PortalSignIn;
use App\Team\Actions\FindTeam;
use App\User\UserEloquentModel;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

/**
 * Lets only a signed-in contact with portal access through, and makes them
 * the person every check in the request is about. A contact whose access was
 * turned off is signed out, and so is a browser that signed in before their
 * email address changed or their access was last turned off. A staff member
 * viewing the portal as a contact is let through only while they are still
 * an owner or admin of the contact's team. Staff are sent to their own
 * dashboard.
 */
final class AuthenticatePortalContact
{
    /**
     * How often someone's "last seen in the portal" is brought up to date.
     */
    private const int SEEN_EVERY_MINUTES = 5;

    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $contact = PortalAuth::contact();

        if ($contact === null) {
            return Auth::guard('web')->check()
                ? to_route('dashboard')
                : redirect()->guest(PortalSignIn::urlForGuest($request));
        }

        if (! $contact->portal_access) {
            Auth::guard(PortalAuth::GUARD)->logout();
            $request->session()->regenerateToken();

            return redirect(PortalSignIn::urlFor($contact->team_id))->withErrors(['email' => __('Your company portal access has been turned off.')]);
        }

        if (PortalAccess::isViewingAs()) {
            if (! self::mayStillViewAs($request, $contact)) {
                Auth::guard(PortalAuth::GUARD)->logoutCurrentDevice();
                $request->session()->forget(PortalSession::VIEWING_AS);

                return to_route('dashboard');
            }
        } elseif (self::signedInBeforeSessionsEnded($request, $contact)) {
            Auth::guard(PortalAuth::GUARD)->logout();
            $request->session()->regenerateToken();

            return redirect(PortalSignIn::urlFor($contact->team_id))->withErrors(['email' => __('Sign in again to keep using the company portal.')]);
        }

        Auth::shouldUse(PortalAuth::GUARD);

        if (! PortalAccess::isViewingAs() && ($contact->portal_last_seen_at === null || $contact->portal_last_seen_at->lt(CarbonImmutable::now()->subMinutes(self::SEEN_EVERY_MINUTES)))) {
            $contact->newQueryWithoutScopes()->whereKey($contact->id)->update(['portal_last_seen_at' => CarbonImmutable::now()]);
        }

        return $next($request);
    }

    /**
     * Whether the staff member viewing the portal as the contact may still:
     * they are signed in, and still an owner or admin of the contact's team.
     */
    private static function mayStillViewAs(Request $request, ContactEloquentModel $contact): bool
    {
        $staff = Auth::guard('web')->user();

        return $staff instanceof UserEloquentModel
            && $staff->id === $request->session()->get(PortalSession::VIEWING_AS)
            && Gate::forUser($staff)->allows('viewPortalAsContact', FindTeam::byId($contact->team_id));
    }

    /**
     * Whether this browser signed in before the contact's sign-ins were last
     * ended. A browser let back in by its remember-me cookie counts from now:
     * the cookies from before stopped working when the sign-ins were ended.
     */
    private static function signedInBeforeSessionsEnded(Request $request, ContactEloquentModel $contact): bool
    {
        $signedInAt = $request->session()->get(PortalSession::SIGNED_IN_AT);

        if (! is_int($signedInAt)) {
            if (Auth::guard(PortalAuth::GUARD)->viaRemember()) {
                $request->session()->put(PortalSession::SIGNED_IN_AT, CarbonImmutable::now()->getTimestamp());

                return false;
            }

            $signedInAt = 0;
        }

        return $contact->portal_sessions_ended_at !== null
            && $signedInAt < $contact->portal_sessions_ended_at->getTimestamp();
    }
}
