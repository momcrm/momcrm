<?php

declare(strict_types=1);

namespace App\Asset\Controllers;

use App\Customer\Actions\FindCustomer;
use App\Customer\Exceptions\CouldNotFindCustomer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Assets are added in a dialog on the customer's Assets tab, so this opens
 * that tab with the dialog showing.
 */
final class CreateAssetController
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

        return to_route('customers.assets', [$found->getId()->toString(), 'new' => 1]);
    }
}
