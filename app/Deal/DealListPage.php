<?php

declare(strict_types=1);

namespace App\Deal;

use App\AccessRule\AccessResourceEnum;
use App\AccessRule\Engine\AccessAbilities;
use App\CustomField\Actions\FindCustomField;
use App\CustomField\CustomFieldRelationLabels;
use App\CustomField\CustomFieldTargetEnum;
use App\Deal\Actions\FindDeal;
use App\Shared\MorphMapKeyEnum;
use App\Task\Actions\FindTask;
use Illuminate\Http\Request;

/**
 * What the deals page sends: a page of deals as the record table shows
 * them, or every deal (up to a limit) in board order for the board, and
 * the view, search, filters and sort it was asked for. The table's sort is
 * kept while the board is shown. A company's Deals tab lists only its own.
 */
final class DealListPage
{
    /** With no sort asked for, the newest deals come first. A sort is descending unless `direction=asc` is asked for. */
    public const string DEFAULT_SORT = 'created_at';

    /** The board shows every deal it can at once, as the ticket board does. */
    private const int BOARD_LIMIT = 500;

    private const int TABLE_PAGE_SIZE = 50;

    /**
     * @return array{deals: mixed, filters: array<string, mixed>}
     */
    public static function props(Request $request, string $teamId, ?string $customerId = null): array
    {
        $fields = FindCustomField::listForTeam($teamId, CustomFieldTargetEnum::Deal);
        $filters = DealListFilters::fromRequest($request, $fields);

        if ($customerId !== null) {
            $filters = $filters->forCustomer($customerId);
        }
        $sort = $request->string('sort')->toString();
        $sort = FindDeal::isKnownSort($sort, $fields) ? $sort : self::DEFAULT_SORT;
        $direction = $request->query('direction') === 'asc' ? 'asc' : 'desc';

        $deals = $filters->isBoard()
            ? FindDeal::paginateForTeam($teamId, $filters, FindDeal::BOARD_SORT, 'asc', self::BOARD_LIMIT)
            : FindDeal::paginateForTeam($teamId, $filters, $sort, $direction, self::TABLE_PAGE_SIZE);
        $labels = CustomFieldRelationLabels::for(
            $teamId,
            CustomFieldTargetEnum::Deal,
            ...array_map(fn (Deal $deal): array => $deal->getCustomFields()->toValues(), $deals->items()),
        );
        $names = FindDeal::partyNamesForTeam($teamId, $deals->items());

        $openTasks = FindTask::openCountsFor(MorphMapKeyEnum::Deal, array_map(fn (Deal $deal): string => $deal->getId()->toString(), $deals->items()));

        return [
            'deals' => $deals->through(fn (Deal $deal): array => [
                ...self::listItem($deal, $names),
                'custom_field_labels' => CustomFieldRelationLabels::only($labels, $deal->getCustomFields()->toValues()),
                'open_tasks_count' => $openTasks[$deal->getId()->toString()] ?? 0,
                'can' => AccessAbilities::for($request->user(), AccessResourceEnum::Deal, $deal),
            ]),
            'filters' => [
                ...$filters->toArray(),
                'sort' => $sort,
                'direction' => $direction,
            ],
        ];
    }

    /**
     * A deal as lists show it: its fields, and the names of its company and
     * contact from `$names`, as FindDeal::partyNamesForTeam() gives them.
     *
     * @param  array{customers: array<string, string>, contacts: array<string, string>}  $names
     * @return array<string, mixed>
     */
    public static function listItem(Deal $deal, array $names): array
    {
        return [
            ...$deal->toSummary(),
            'customer_name' => $names['customers'][$deal->getCustomerId()->toNullableString() ?? ''] ?? null,
            'contact_name' => $names['contacts'][$deal->getContactId()->toNullableString() ?? ''] ?? null,
        ];
    }
}
