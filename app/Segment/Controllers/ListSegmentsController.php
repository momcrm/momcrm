<?php

declare(strict_types=1);

namespace App\Segment\Controllers;

use App\Segment\Actions\FindSegment;
use App\Segment\Segment;
use App\Segment\SegmentAudience;
use App\TeamUser\Actions\FindTeamMembers;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The team's segments by name: who each is of, how many people it matches
 * now and at how many addresses they can be sent marketing emails.
 */
final class ListSegmentsController
{
    public function __invoke(Request $request): Response
    {
        $teamId = (string) $request->user()?->current_team_id;
        $members = FindTeamMembers::optionsForTeam($teamId)->pluck('name', 'id');

        return Inertia::render('segments/index', [
            'segments' => FindSegment::listForTeam($teamId)
                ->map(fn (Segment $segment): array => [
                    'id' => $segment->getId()->toString(),
                    'name' => $segment->getName()->toString(),
                    'target' => $segment->getTarget()->toEnum()->value,
                    'target_label' => $segment->getTarget()->toEnum()->label(),
                    ...SegmentAudience::counts($segment),
                    'created_by_name' => $members->get($segment->getCreatedBy()->toString()),
                    'updated_at' => $segment->getUpdatedAt()->toNullableCarbon()?->toIso8601String(),
                ])
                ->values()
                ->all(),
        ]);
    }
}
