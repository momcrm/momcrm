<?php

declare(strict_types=1);

namespace App\Lead;

use App\AccessRule\AccessResourceEnum;
use App\AccessRule\Engine\AccessAbilities;
use App\CustomField\Actions\FindCustomField;
use App\CustomField\CustomFieldRelationLabels;
use App\CustomField\CustomFieldTargetEnum;
use App\Lead\Actions\FindLead;
use Illuminate\Http\Request;

/**
 * What the leads page sends: a page of leads as the record table shows
 * them, and the search, filters and sort it was asked for.
 */
final class LeadListPage
{
    /** With no sort asked for, the newest leads come first. A sort is descending unless `direction=asc` is asked for. */
    public const string DEFAULT_SORT = 'created_at';

    /**
     * @return array{leads: mixed, filters: array<string, mixed>}
     */
    public static function props(Request $request, string $teamId): array
    {
        $fields = FindCustomField::listForTeam($teamId, CustomFieldTargetEnum::Lead);
        $filters = LeadListFilters::fromRequest($request, $fields);
        $sort = $request->string('sort')->toString();
        $sort = FindLead::isKnownSort($sort, $fields) ? $sort : self::DEFAULT_SORT;
        $direction = $request->query('direction') === 'asc' ? 'asc' : 'desc';

        $leads = FindLead::paginateForTeam($teamId, $filters, $sort, $direction);
        $labels = CustomFieldRelationLabels::for(
            $teamId,
            CustomFieldTargetEnum::Lead,
            ...array_map(fn (Lead $lead): array => $lead->getCustomFields()->toValues(), $leads->items()),
        );

        return [
            'leads' => $leads->through(fn (Lead $lead): array => [
                ...$lead->toSummary(),
                'custom_field_labels' => CustomFieldRelationLabels::only($labels, $lead->getCustomFields()->toValues()),
                'can' => AccessAbilities::for($request->user(), AccessResourceEnum::Lead, $lead),
            ]),
            'filters' => [
                ...$filters->toArray(),
                'sort' => $sort,
                'direction' => $direction,
            ],
        ];
    }
}
