<?php

declare(strict_types=1);

namespace App\Customer\Controllers;

use App\AccessRule\AccessResourceEnum;
use App\AccessRule\Engine\AccessAbilities;
use App\Contact\Actions\FindContact;
use App\Customer\Actions\FindCustomer;
use App\Customer\CustomerWorkspace;
use App\Customer\Exceptions\CouldNotFindCustomer;
use App\Deal\DealListPage;
use App\Shared\CurrencyEnum;
use App\TeamUser\Actions\FindTeamMembers;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The company's Deals tab: its deals as a record table or a board, as the
 * Deals page shows them, with what their pickers and the New deal dialog
 * offer.
 */
final class ListCustomerDealsController
{
    /**
     * @throws CouldNotFindCustomer
     */
    public function __invoke(Request $request, string $customer): Response
    {
        $workspace = CustomerWorkspace::open($request, $customer);
        $teamId = $workspace->teamId;

        return Inertia::render('customers/workspace/deals', [
            ...$workspace->props($request),
            ...DealListPage::props($request, $teamId, $workspace->customerId()),
            'members' => FindTeamMembers::optionsForTeam($teamId),
            'customers' => FindCustomer::optionsForTeam($teamId)->values()->all(),
            'contacts' => FindContact::optionsForTeam($teamId)->all(),
            'currencies' => CurrencyEnum::options(),
            'can' => AccessAbilities::for($request->user(), AccessResourceEnum::Deal),
        ]);
    }
}
