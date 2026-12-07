<?php

declare(strict_types=1);

namespace App\Contact\Controllers;

use App\Contact\Actions\FindContact;
use App\Contact\ContactListPage;
use App\Contact\Exceptions\CouldNotFindContact;
use App\Contact\OpenedContact;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The team's contacts as a record table. With `?contact=` it also sends that
 * contact's details for its sheet.
 */
final class ListContactsController
{
    /**
     * @throws CouldNotFindContact
     */
    public function __invoke(Request $request): Response
    {
        $teamId = (string) $request->user()?->current_team_id;
        $opened = $request->query('contact');

        return Inertia::render('contacts/index', [
            ...ContactListPage::props($request, $teamId),
            ...(is_string($opened) ? self::opened($request, $teamId, $opened) : ['opened' => null]),
        ]);
    }

    /**
     * The contact open in its sheet.
     *
     * @return array{opened: array<string, mixed>, customFieldLabels: array<string, string>}
     *
     * @throws CouldNotFindContact
     */
    private static function opened(Request $request, string $teamId, string $contactId): array
    {
        $contact = FindContact::byIdForTeam($contactId, $teamId);

        if ($contact->isNull()) {
            throw CouldNotFindContact::notFound();
        }

        return OpenedContact::props($request, $contact);
    }
}
