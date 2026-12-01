<?php

declare(strict_types=1);

namespace App\Team\Controllers;

use App\Team\Actions\FindTeam;
use App\Team\Exceptions\CouldNotViewTeam;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

final class EditSidebarController
{
    /**
     * @throws CouldNotViewTeam
     */
    public function __invoke(Request $request): Response
    {
        $team = FindTeam::byIdForMember(id: $request->user()?->current_team_id, userId: (string) $request->user()?->id);

        if ($team->isNull()) {
            throw CouldNotViewTeam::notFound();
        }

        Gate::authorize('manageSidebar', $team);

        return Inertia::render('settings/sidebar', [
            'sidebar' => $team->getSidebarLayout()->toSidebar(),
            'isDefault' => $team->getSidebarLayout()->isNull(),
        ]);
    }
}
