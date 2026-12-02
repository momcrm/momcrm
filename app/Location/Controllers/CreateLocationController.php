<?php

declare(strict_types=1);

namespace App\Location\Controllers;

use App\Customer\Actions\FindCustomer;
use App\Customer\Exceptions\CouldNotFindCustomer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Locations are added in a dialog on the customer's Locations tab, so this
 * opens that tab with the dialog showing.
 */
final class CreateLocationController
{
    /**
     * @throws CouldNotFindCustomer
     */
    public function __invoke(Request $request, string $customer): RedirectResponse
    {
        $found = FindCustomer::byIdForTeam($customer, $request->user()?->current_team_id);

        if ($found->isNull()) {
            throw CouldNotFindCustomer::notFound();
        }

        return to_route('customers.locations', [$found->getId()->toString(), 'new' => 1]);
    }
}
