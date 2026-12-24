<?php

declare(strict_types=1);

namespace App\EmailSequence\Controllers;

use App\EmailSequence\Actions\FindEmailSequence;
use App\EmailSequence\EmailSequenceAccess;
use App\EmailSequence\EmailSequencePage;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The team's sequences by name: whether each is on, whose people go
 * through it and how they are getting on. Everyone in the team may look.
 */
final class ListEmailSequencesController
{
    public function __invoke(Request $request): Response
    {
        $teamId = (string) $request->user()?->current_team_id;

        return Inertia::render('sequences/index', [
            'sequences' => EmailSequencePage::list($teamId, FindEmailSequence::listForTeam($teamId)),
            'enabled' => config()->boolean('marketing.broadcasts.enabled'),
            'can' => ['manage' => EmailSequenceAccess::canManage($request)],
        ]);
    }
}
