<?php

declare(strict_types=1);

namespace App\Contact\Controllers;

use App\Contact\Actions\FindContact;
use App\Contact\Exceptions\CouldNotFindContact;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Contacts are edited in a sheet on their customer's Contacts tab, so this
 * opens that tab with the contact's sheet showing.
 */
final class EditContactController
{
    /**
     * @throws CouldNotFindContact
     */
    public function __invoke(Request $request, string $contact): RedirectResponse
    {
        $found = FindContact::byIdForTeam($contact, (string) $request->user()?->current_team_id);

        if ($found->isNull()) {
            throw CouldNotFindContact::notFound();
        }

        return to_route('customers.contacts', [$found->getCustomerId()->toString(), 'contact' => $found->getId()->toString()]);
    }
}
