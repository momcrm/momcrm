<?php

declare(strict_types=1);

namespace App\Lead;

use App\AccessRule\AccessResourceEnum;
use App\AccessRule\Engine\AccessAbilities;
use App\CustomField\Actions\FindCustomField;
use App\CustomField\CustomFieldRelationLabels;
use App\CustomField\CustomFieldTargetEnum;
use App\EmailPreference\Actions\FindEmailPreference;
use App\EmailPreference\Properties\Email as PreferenceEmail;
use App\EmailScore\Actions\FindEmailScore;
use App\Lead\Actions\FindLead;
use App\Shared\MorphMapKeyEnum;
use App\Task\Actions\FindTask;
use Illuminate\Http\Request;

/**
 * What the leads page sends: a page of leads as the record table shows
 * them, or every lead (up to a limit) in board order for the board, and
 * the view, search, filters and sort it was asked for. The table's sort is
 * kept while the board is shown.
 */
final class LeadListPage
{
    /** With no sort asked for, the newest leads come first. A sort is descending unless `direction=asc` is asked for. */
    public const string DEFAULT_SORT = 'created_at';

    /** The board shows every lead it can at once, as the ticket board does. */
    private const int BOARD_LIMIT = 500;

    private const int TABLE_PAGE_SIZE = 50;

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

        $leads = $filters->isBoard()
            ? FindLead::paginateForTeam($teamId, $filters, FindLead::BOARD_SORT, 'asc', self::BOARD_LIMIT)
            : FindLead::paginateForTeam($teamId, $filters, $sort, $direction, self::TABLE_PAGE_SIZE);
        $labels = CustomFieldRelationLabels::for(
            $teamId,
            CustomFieldTargetEnum::Lead,
            ...array_map(fn (Lead $lead): array => $lead->getCustomFields()->toValues(), $leads->items()),
        );

        $openTasks = FindTask::openCountsFor(MorphMapKeyEnum::Lead, array_map(fn (Lead $lead): string => $lead->getId()->toString(), $leads->items()));
        $emails = array_map(fn (Lead $lead): ?string => $lead->getEmail()->toNullableString(), $leads->items());
        $marketing = FindEmailPreference::statusesForTeam($teamId, $emails);
        $scores = FindEmailScore::forAddresses($teamId, $emails);

        return [
            'leads' => $leads->through(fn (Lead $lead): array => [
                ...$lead->toSummary(),
                'custom_field_labels' => CustomFieldRelationLabels::only($labels, $lead->getCustomFields()->toValues()),
                'open_tasks_count' => $openTasks[$lead->getId()->toString()] ?? 0,
                'marketing_status' => $marketing[PreferenceEmail::normalise($lead->getEmail()->toNullableString())] ?? null,
                'email_score' => $scores[PreferenceEmail::normalise($lead->getEmail()->toNullableString())] ?? 0,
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
