<?php

declare(strict_types=1);

namespace App\Contact\Controllers;

use App\AccessRule\AccessResourceEnum;
use App\AccessRule\Engine\AccessAbilities;
use App\Contact\Actions\FindContact;
use App\Contact\Contact;
use App\Contact\ContactListFilters;
use App\Contact\Exceptions\CouldNotFindContact;
use App\Contact\OpenedContact;
use App\CustomField\Actions\FindCustomField;
use App\CustomField\CustomFieldQuery;
use App\CustomField\CustomFieldRelationLabels;
use App\CustomField\CustomFieldTargetEnum;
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
        $fields = FindCustomField::listForTeam($teamId, CustomFieldTargetEnum::Contact);
        $filters = ContactListFilters::fromRequest($request, $fields);
        $sort = $request->string('sort')->toString();
        $sort = array_key_exists($sort, FindContact::SORTS) || $sort === FindContact::SORT_BY_COMPANY || CustomFieldQuery::sortField($sort, $fields)->isNotNull() ? $sort : 'name';
        $direction = $request->query('direction') === 'desc' ? 'desc' : 'asc';

        $contacts = FindContact::paginateForTeam(
            $teamId,
            $filters->search,
            roleId: $filters->roleId,
            isPrimary: $filters->isPrimary,
            hasPortalAccess: $filters->hasPortalAccess,
            customFields: $filters->customFields,
            sort: $sort,
            direction: $direction,
        );
        $opened = $request->query('contact');
        $labels = CustomFieldRelationLabels::for(
            $teamId,
            CustomFieldTargetEnum::Contact,
            ...array_map(fn (Contact $contact): array => $contact->getCustomFields()->toValues(), $contacts->items()),
        );

        return Inertia::render('contacts/index', [
            'contacts' => $contacts->through(fn (Contact $contact): array => [
                ...$contact->toSummary(),
                'customer_name' => $contact->getCustomer()->toNullableData()?->getName()->toString(),
                'custom_field_labels' => CustomFieldRelationLabels::only($labels, $contact->getCustomFields()->toValues()),
                'created_at' => $contact->getCreatedAt()->toNullableCarbon()?->toIso8601String(),
                'updated_at' => $contact->getUpdatedAt()->toNullableCarbon()?->toIso8601String(),
                'can' => AccessAbilities::for($request->user(), AccessResourceEnum::Contact, $contact),
            ]),
            'filters' => [
                ...$filters->toArray(),
                'sort' => $sort,
                'direction' => $direction,
            ],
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
