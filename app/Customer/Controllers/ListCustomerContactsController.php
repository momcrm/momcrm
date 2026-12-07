<?php

declare(strict_types=1);

namespace App\Customer\Controllers;

use App\Contact\Actions\FindContact;
use App\Contact\ContactListPage;
use App\Contact\Exceptions\CouldNotFindContact;
use App\Contact\OpenedContact;
use App\Customer\CustomerWorkspace;
use App\Customer\Exceptions\CouldNotFindCustomer;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The customer's contacts tab: their contacts as a record table, the main
 * contact first unless another sort is picked. With `?contact=` it also
 * sends that contact's details for its sheet.
 */
final class ListCustomerContactsController
{
    /**
     * @throws CouldNotFindCustomer
     * @throws CouldNotFindContact
     */
    public function __invoke(Request $request, string $customer): Response
    {
        $workspace = CustomerWorkspace::open($request, $customer);
        $opened = $request->query('contact');

        return Inertia::render('customers/workspace/contacts', [
            ...$workspace->props($request),
            ...ContactListPage::props($request, $workspace->teamId, $workspace->customerId(), 'is_primary', 'desc'),
            ...(is_string($opened) ? self::opened($request, $workspace, $opened) : ['opened' => null]),
        ]);
    }

    /**
     * The contact open in its sheet, which must be one of this customer's.
     *
     * @return array{opened: array<string, mixed>, customFieldLabels: array<string, string>}
     *
     * @throws CouldNotFindContact
     */
    private static function opened(Request $request, CustomerWorkspace $workspace, string $contactId): array
    {
        $contact = FindContact::byIdForTeam($contactId, $workspace->teamId);

        if ($contact->isNull() || ! $contact->getCustomerId()->equalsTo($workspace->customerId())) {
            throw CouldNotFindContact::notFound();
        }

        return OpenedContact::props($request, $contact);
    }
}
