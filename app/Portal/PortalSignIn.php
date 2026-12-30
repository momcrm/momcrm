<?php

declare(strict_types=1);

namespace App\Portal;

use App\Contact\Contact;
use App\Portal\Actions\FindPortalContacts;
use App\Team\Actions\FindTeam;
use App\Team\Team;
use App\User\Properties\Email;
use App\User\UserEloquentModel;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Whose name and logo someone signing in to the customer portal sees. Staff
 * and every team's customers sign in on the same page, so it carries a team's
 * name only when the link to it says which team, as an invitation's does.
 *
 * It is never picked by the address someone types: that would tell anyone
 * whose customer the address is. Only the emailed code may go by the address,
 * as nobody but the person it belongs to reads it.
 */
final class PortalSignIn
{
    /**
     * What names the team in a link to the log-in page, or to a portal page
     * that whoever opens it may have to sign in for.
     */
    public const string PARAMETER = 'portal';

    /**
     * Remembers the team the log-in page's link names, for the pages after
     * it, and forgets the one before when the link names none.
     */
    public static function rememberTeam(Request $request): void
    {
        $id = self::linkedTeamId($request);

        if ($id !== null && FindTeam::byId($id)->isNotNull()) {
            $request->session()->put(PortalSession::SIGNING_IN_TO, $id);

            return;
        }

        self::forgetTeam($request);
    }

    public static function forgetTeam(Request $request): void
    {
        $request->session()->forget(PortalSession::SIGNING_IN_TO);
    }

    /**
     * The team whose portal is being signed in to; null when no link said.
     *
     * @return array{id: string, name: string, logoUrl: ?string}|null
     */
    public static function brand(Request $request): ?array
    {
        $team = FindTeam::byId(self::teamId($request));

        return $team->isNull() ? null : [
            'id' => $team->getId()->toString(),
            'name' => $team->getName()->toString(),
            'logoUrl' => $team->getLogoUrl(),
        ];
    }

    /**
     * The log-in page, still for the team being signed in to.
     */
    public static function url(Request $request): string
    {
        return self::urlFor(self::teamId($request));
    }

    /**
     * Where someone who is not signed in goes to open the page they asked
     * for: the log-in page, for the team its link names, if any.
     */
    public static function urlForGuest(Request $request): string
    {
        return self::urlFor(self::linkedTeamId($request));
    }

    public static function urlFor(?string $teamId, ?string $email = null): string
    {
        return route('login', array_filter([
            'email' => $email,
            self::PARAMETER => $teamId,
        ], is_string(...)));
    }

    /**
     * The team a sign-in code to this address comes from: the one whose
     * portal they are signing in to, or else the only one they are a
     * customer's contact of. Null, for MomCRM itself, when they have no portal
     * access there, or when it is not clear which place they want to go.
     */
    public static function senderFor(Request $request, string $email): ?Team
    {
        $teamIds = array_unique(array_map(
            fn (Contact $contact): string => $contact->getTeamId()->toString(),
            array_values(FindPortalContacts::forEmail($email)->all()),
        ));
        $teamId = self::teamId($request);

        if ($teamId !== null && in_array($teamId, $teamIds, true)) {
            return FindTeam::byId($teamId);
        }

        $isStaff = UserEloquentModel::query()->where(Email::getDatabaseTableColumnName(), mb_strtolower($email))->exists();

        return count($teamIds) === 1 && ! $isStaff ? FindTeam::byId($teamIds[0]) : null;
    }

    private static function linkedTeamId(Request $request): ?string
    {
        $id = $request->query(self::PARAMETER);

        return is_string($id) && Str::isUuid($id) ? $id : null;
    }

    private static function teamId(Request $request): ?string
    {
        $id = $request->session()->get(PortalSession::SIGNING_IN_TO);

        return is_string($id) ? $id : null;
    }
}
