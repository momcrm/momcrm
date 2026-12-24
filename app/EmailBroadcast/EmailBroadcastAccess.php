<?php

declare(strict_types=1);

namespace App\EmailBroadcast;

use App\EmailBroadcast\Actions\FindEmailBroadcast;
use App\EmailBroadcast\Exceptions\CouldNotFindEmailBroadcast;
use App\Team\Actions\FindTeam;
use App\Team\Team;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Who may do what with a team's broadcasts. Everyone in the team may read
 * them and how they went. Writing, sending and deleting them is for owners
 * and admins, as a broadcast goes out in the team's name to many people at
 * once (TeamPolicy::sendBroadcasts).
 */
final class EmailBroadcastAccess
{
    /**
     * The broadcast the request's address names, when it is one of the
     * signed-in member's team.
     *
     * @throws CouldNotFindEmailBroadcast
     */
    public static function broadcast(Request $request): EmailBroadcast
    {
        $broadcast = FindEmailBroadcast::byIdForTeam((string) $request->route('broadcast'), $request->user()?->current_team_id);

        if ($broadcast->isNull()) {
            throw CouldNotFindEmailBroadcast::notFound();
        }

        return $broadcast;
    }

    public static function canManage(Request $request): bool
    {
        return Gate::allows('sendBroadcasts', self::team($request));
    }

    /**
     * @throws AuthorizationException
     */
    public static function authorizeManaging(Request $request): void
    {
        Gate::authorize('sendBroadcasts', self::team($request));
    }

    public static function team(Request $request): Team
    {
        return FindTeam::byIdForMember($request->user()?->current_team_id, (string) $request->user()?->id);
    }
}
