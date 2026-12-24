<?php

declare(strict_types=1);

namespace App\Contact;

use App\AccessRule\AccessResourceEnum;
use App\AccessRule\Engine\AccessAbilities;
use App\Contact\Actions\FindContact;
use App\CustomField\Actions\FindCustomField;
use App\CustomField\CustomFieldQuery;
use App\CustomField\CustomFieldRelationLabels;
use App\CustomField\CustomFieldTargetEnum;
use App\EmailPreference\Actions\FindEmailPreference;
use App\EmailPreference\Properties\Email as PreferenceEmail;
use App\EmailScore\Actions\FindEmailScore;
use Illuminate\Http\Request;

/**
 * What a page with the contacts record table sends: a page of contacts as
 * the table shows them, and the search, filters and sort it was asked for.
 * Both the Contacts page and a company's Contacts tab send it.
 */
final class ContactListPage
{
    /**
     * A page of the team's contacts, narrowed to one company's when
     * `$customerId` is given. The sort is read from the query string; with
     * none, or one the list doesn't know, it is `$defaultSort` in
     * `$defaultDirection`.
     *
     * @param  'asc'|'desc'  $defaultDirection
     * @return array{contacts: mixed, filters: array<string, mixed>}
     */
    public static function props(
        Request $request,
        string $teamId,
        ?string $customerId = null,
        string $defaultSort = 'name',
        string $defaultDirection = 'asc',
    ): array {
        $fields = FindCustomField::listForTeam($teamId, CustomFieldTargetEnum::Contact);
        $filters = ContactListFilters::fromRequest($request, $fields);
        $filters = $customerId === null ? $filters : $filters->forCustomer($customerId);
        $sort = $request->string('sort')->toString();
        $sort = array_key_exists($sort, FindContact::SORTS) || $sort === FindContact::SORT_BY_COMPANY || CustomFieldQuery::sortField($sort, $fields)->isNotNull() ? $sort : $defaultSort;
        $otherDirection = $defaultDirection === 'asc' ? 'desc' : 'asc';
        $direction = $request->query('direction') === $otherDirection ? $otherDirection : $defaultDirection;

        $contacts = FindContact::paginateForTeam(
            $teamId,
            $filters->search,
            roleId: $filters->roleId,
            isPrimary: $filters->isPrimary,
            hasPortalAccess: $filters->hasPortalAccess,
            customFields: $filters->customFields,
            sort: $sort,
            direction: $direction,
            customerId: $filters->customerId,
            marketing: $filters->marketing,
            score: $filters->score,
        );
        $labels = CustomFieldRelationLabels::for(
            $teamId,
            CustomFieldTargetEnum::Contact,
            ...array_map(fn (Contact $contact): array => $contact->getCustomFields()->toValues(), $contacts->items()),
        );
        $emails = array_map(fn (Contact $contact): ?string => $contact->getEmail()->toNullableString(), $contacts->items());
        $marketing = FindEmailPreference::statusesForTeam($teamId, $emails);
        $scores = FindEmailScore::forAddresses($teamId, $emails);

        return [
            'contacts' => $contacts->through(fn (Contact $contact): array => [
                ...$contact->toSummary(),
                'customer_name' => $contact->getCustomer()->toNullableData()?->getName()->toString(),
                'custom_field_labels' => CustomFieldRelationLabels::only($labels, $contact->getCustomFields()->toValues()),
                'marketing_status' => $marketing[PreferenceEmail::normalise($contact->getEmail()->toNullableString())] ?? null,
                'email_score' => $scores[PreferenceEmail::normalise($contact->getEmail()->toNullableString())] ?? 0,
                'created_at' => $contact->getCreatedAt()->toNullableCarbon()?->toIso8601String(),
                'updated_at' => $contact->getUpdatedAt()->toNullableCarbon()?->toIso8601String(),
                'can' => AccessAbilities::for($request->user(), AccessResourceEnum::Contact, $contact),
            ]),
            'filters' => [
                ...$filters->toArray(),
                'sort' => $sort,
                'direction' => $direction,
            ],
        ];
    }
}
