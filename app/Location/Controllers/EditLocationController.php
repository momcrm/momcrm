<?php

declare(strict_types=1);

namespace App\Location\Controllers;

use App\Location\Actions\FindLocation;
use App\Location\Exceptions\CouldNotFindLocation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Locations are edited in a sheet on their customer's Locations tab, so this
 * opens that tab with the location's sheet showing.
 */
final class EditLocationController
{
    /**
     * @throws CouldNotFindLocation
     */
    public function __invoke(Request $request, string $location): RedirectResponse
    {
        $found = FindLocation::byIdForTeam($location, $request->user()?->current_team_id);

        if ($found->isNull()) {
            throw CouldNotFindLocation::notFound();
        }

        return to_route('customers.locations', [$found->getCustomerId()->toString(), 'location' => $found->getId()->toString()]);
    }
}
