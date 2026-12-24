<?php

declare(strict_types=1);

namespace App\Lead\Controllers;

use App\AccessRule\AccessResourceEnum;
use App\AccessRule\Engine\AccessAbilities;
use App\Lead\LeadEmployeesEnum;
use App\Lead\LeadListPage;
use App\Segment\SegmentAudience;
use App\Segment\SegmentTargetEnum;
use App\TeamUser\Actions\FindTeamMembers;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The team's leads as a record table, with the segment it was opened from
 * when there is one.
 */
final class ListLeadsController
{
    public function __invoke(Request $request): Response
    {
        $teamId = (string) $request->user()?->current_team_id;

        return Inertia::render('leads/index', [
            ...LeadListPage::props($request, $teamId),
            'members' => FindTeamMembers::optionsForTeam($teamId),
            'employeeOptions' => LeadEmployeesEnum::options(),
            'segment' => SegmentAudience::opened($request, $teamId, SegmentTargetEnum::Lead),
            'can' => AccessAbilities::for($request->user(), AccessResourceEnum::Lead),
        ]);
    }
}
