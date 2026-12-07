<?php

declare(strict_types=1);

namespace App\Contact\Controllers;

use App\Contact\Actions\FindContact;
use App\Contact\Exceptions\CouldNotFindContact;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Opens the contact in its sheet on the Contacts page.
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

        return to_route('contacts.index', ['contact' => $found->getId()->toString()]);
    }
}
