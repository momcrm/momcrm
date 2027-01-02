<?php

declare(strict_types=1);

namespace App\Search\Controllers;

use App\Search\WorkspaceSearch;
use App\User\UserEloquentModel;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Powers the command palette: the current team's records matching a search term,
 * or the most recent tickets when there is no term yet.
 */
final class SearchWorkspaceController
{
    public function __invoke(Request $request): JsonResponse
    {
        /** @var UserEloquentModel $user */
        $user = $request->user();
        $teamId = (string) $user->current_team_id;
        $term = trim((string) $request->query('q', ''));

        return response()->json($term === ''
            ? ['recentTickets' => WorkspaceSearch::tickets($teamId, null)]
            : WorkspaceSearch::for($teamId, $user->id, $term));
    }
}
