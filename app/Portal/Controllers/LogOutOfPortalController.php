<?php

declare(strict_types=1);

namespace App\Portal\Controllers;

use App\Activity\Actions\RecordActivity;
use App\Activity\ActivityTypeEnum;
use App\Auth\AuthSession;
use App\Contact\Contact;
use App\Portal\PortalAccess;
use App\Portal\PortalAuth;
use App\Portal\PortalSession;
use App\Portal\PortalSignIn;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Signs out of the customer portal only. The session lives on, as a staff
 * member viewing the portal as a contact is still signed in as staff.
 */
final class LogOutOfPortalController
{
    public function __invoke(Request $request): RedirectResponse
    {
        $contact = PortalAuth::contact();
        $teamId = null;

        // A staff member who stops viewing the portal as a contact is not the contact signing out.
        if ($contact !== null && ! PortalAccess::isViewingAs()) {
            $teamId = $contact->team_id;

            RecordActivity::for(
                type: ActivityTypeEnum::PortalSignedOut,
                userId: null,
                teamId: $contact->team_id,
                subject: $contact,
                details: ['actor_name' => Contact::fromEloquentModel($contact)->getFullName()],
            );
        }

        Auth::guard(PortalAuth::GUARD)->logout();
        $request->session()->forget([AuthSession::PROVEN_EMAIL, PortalSession::VIEWING_AS]);
        $request->session()->regenerateToken();

        return redirect(PortalSignIn::urlFor($teamId));
    }
}
