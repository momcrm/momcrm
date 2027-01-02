<?php

declare(strict_types=1);

namespace App\AiConnection\Middleware;

use App\AiConnection\Actions\FindAiConnection;
use App\AiConnection\Actions\MarkAiConnectionUsed;
use App\AiConnection\CurrentAiConnection;
use App\Team\Actions\FindTeam;
use App\Team\Team;
use App\User\Properties\CurrentTeamId;
use App\User\UserEloquentModel;
use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Laravel\Passport\AccessToken;
use Symfony\Component\HttpFoundation\Response;

/**
 * Puts a request from an AI app in the team it was connected to, whichever
 * team the person has open in their browser.
 *
 * Checked on every request, so an app stops working the moment it is
 * disconnected, the person leaves the team or the owner turns AI apps off.
 * The answer is then 401, which makes the app ask to be connected again.
 */
final class UseAiConnection
{
    /**
     * @param  Closure(Request): (Response)  $next
     *
     * @throws AuthenticationException
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $token = $user instanceof UserEloquentModel ? $user->currentAccessToken() : null;

        if (! $user instanceof UserEloquentModel || ! $token instanceof AccessToken || ! $user->hasVerifiedEmail()) {
            throw self::refused();
        }

        $connection = FindAiConnection::forApp($token->oauth_client_id, $user->id);
        $team = $connection->isNull()
            ? Team::new()
            : FindTeam::byIdForMember(id: $connection->getTeamId()->toString(), userId: $user->id);

        if ($team->isNull() || ! $team->getAllowsAiApps()->toBoolean()) {
            throw self::refused();
        }

        // Everything that is limited to a team reads this. Only this copy of
        // the person changes, and it counts as unchanged, so saving them
        // can't move their browser to another team.
        $column = CurrentTeamId::getDatabaseTableColumnName();
        $user->setAttribute($column, $team->getId()->toString());
        $user->syncOriginalAttribute($column);

        CurrentAiConnection::set($request, $connection);
        MarkAiConnectionUsed::fromAiConnection($connection);

        return $next($request);
    }

    private static function refused(): AuthenticationException
    {
        return new AuthenticationException(guards: ['api']);
    }
}
