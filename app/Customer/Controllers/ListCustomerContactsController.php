<?php

declare(strict_types=1);

namespace App\Customer\Controllers;

use App\AccessRule\AccessResourceEnum;
use App\AccessRule\Engine\AccessAbilities;
use App\Contact\Actions\FindContact;
use App\Contact\Contact;
use App\Contact\Exceptions\CouldNotFindContact;
use App\Customer\Actions\FindCustomer;
use App\Customer\CustomerWorkspace;
use App\Customer\Exceptions\CouldNotFindCustomer;
use App\CustomField\Actions\FindLinkedRecords;
use App\CustomField\CustomFieldRelationEnum;
use App\CustomField\CustomFieldRelationLabels;
use App\CustomField\CustomFieldTargetEnum;
use App\Team\Actions\FindTeam;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The customer's contacts tab, main contact first. With `?contact=` it also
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
            'contacts' => FindContact::forCustomer($workspace->customerId(), $workspace->teamId)
                ->map(fn (Contact $contact): array => $contact->toSummary())
                ->values()
                ->all(),
            ...(is_string($opened) ? self::opened($request, $workspace, $opened) : ['opened' => null]),
        ]);
    }

    /**
     * The contact open in its sheet, what links to it and what may be done with it.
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

        return [
            'opened' => [
                'contact' => $contact->toSummary(),
                'can' => AccessAbilities::for($request->user(), AccessResourceEnum::Contact, $contact),
                'canViewInPortal' => Gate::allows('viewPortalAsContact', FindTeam::byId($workspace->teamId)),
                'customers' => FindCustomer::optionsForTeam($workspace->teamId),
                'linkedRecords' => FindLinkedRecords::to($workspace->teamId, $workspace->userId, CustomFieldRelationEnum::Contact, $contactId),
                'dates' => [
                    'created_at' => $contact->getCreatedAt()->toNullableISOString(),
                    'updated_at' => $contact->getUpdatedAt()->toNullableISOString(),
                ],
            ],
            'customFieldLabels' => CustomFieldRelationLabels::for($workspace->teamId, CustomFieldTargetEnum::Contact, $contact->getCustomFields()->toValues()),
        ];
    }
}
