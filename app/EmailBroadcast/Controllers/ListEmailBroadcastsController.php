<?php

declare(strict_types=1);

namespace App\EmailBroadcast\Controllers;

use App\EmailBroadcast\Actions\FindEmailBroadcast;
use App\EmailBroadcast\EmailBroadcastAccess;
use App\EmailBroadcast\EmailBroadcastPage;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The team's broadcasts, the newest first: where each is, who it goes to
 * and how it went. Everyone in the team may look.
 */
final class ListEmailBroadcastsController
{
    public function __invoke(Request $request): Response
    {
        $teamId = (string) $request->user()?->current_team_id;

        return Inertia::render('broadcasts/index', [
            'broadcasts' => EmailBroadcastPage::list($teamId, FindEmailBroadcast::listForTeam($teamId)),
            'enabled' => config()->boolean('marketing.broadcasts.enabled'),
            'can' => ['manage' => EmailBroadcastAccess::canManage($request)],
        ]);
    }
}
