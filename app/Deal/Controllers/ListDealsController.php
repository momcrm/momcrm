<?php

declare(strict_types=1);

namespace App\Deal\Controllers;

use App\AccessRule\AccessResourceEnum;
use App\AccessRule\Engine\AccessAbilities;
use App\Contact\Actions\FindContact;
use App\Customer\Actions\FindCustomer;
use App\Deal\DealListPage;
use App\Shared\CurrencyEnum;
use App\TeamUser\Actions\FindTeamMembers;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The team's deals as a record table or a board, with what their pickers
 * offer: members, companies, contacts and currencies.
 */
final class ListDealsController
{
    public function __invoke(Request $request): Response
    {
        $teamId = (string) $request->user()?->current_team_id;

        return Inertia::render('deals/index', [
            ...DealListPage::props($request, $teamId),
            'members' => FindTeamMembers::optionsForTeam($teamId),
            'customers' => FindCustomer::optionsForTeam($teamId)->values()->all(),
            'contacts' => FindContact::optionsForTeam($teamId)->all(),
            'currencies' => CurrencyEnum::options(),
            'can' => AccessAbilities::for($request->user(), AccessResourceEnum::Deal),
        ]);
    }
}
