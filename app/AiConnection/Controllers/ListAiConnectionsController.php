<?php

declare(strict_types=1);

namespace App\AiConnection\Controllers;

use App\AiConnection\Actions\FindAiConnection;
use App\AiConnection\AiConnection;
use App\Team\Actions\FindTeam;
use App\Team\Team;
use App\User\UserEloquentModel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Settings → AI apps: how to connect one, and the ones the person connected.
 */
final class ListAiConnectionsController
{
    public function __invoke(Request $request): Response
    {
        /** @var UserEloquentModel $user */
        $user = $request->user();
        $teams = FindTeam::allForMember($user->id);
        $currentTeam = FindTeam::byIdForMember(id: $user->current_team_id, userId: $user->id);

        return Inertia::render('settings/ai-apps', [
            'serverUrl' => route('mcp'),
            'team' => $currentTeam->isNull() ? null : [
                'name' => $currentTeam->getName()->toString(),
                'allows_ai_apps' => $currentTeam->getAllowsAiApps()->toBoolean(),
                'can_update' => Gate::allows('update', $currentTeam),
            ],
            'connections' => FindAiConnection::allForUser($user->id)
                ->map(function (AiConnection $connection) use ($teams): array {
                    $team = $teams->first(fn (Team $team): bool => $team->getId()->equalsTo($connection->getTeamId()->toString()));

                    return [
                        'id' => $connection->getId()->toString(),
                        'name' => $connection->getName()->toString(),
                        'team_name' => $team->getName()->toNullableString(),
                        'is_working' => $team->getAllowsAiApps()->toBoolean(),
                        'can_write' => $connection->getCanWrite()->toBoolean(),
                        'last_used_at' => $connection->getLastUsedAt()->toNullableISOString(),
                        'created_at' => $connection->getCreatedAt()->toNullableISOString(),
                    ];
                })
                ->values()
                ->all(),
        ]);
    }
}
