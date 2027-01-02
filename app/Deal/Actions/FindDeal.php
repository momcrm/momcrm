<?php

declare(strict_types=1);

namespace App\Deal\Actions;

use App\Choice\ChoiceEloquentModel;
use App\Contact\ContactEloquentModel;
use App\Customer\CustomerEloquentModel;
use App\CustomField\Actions\FindCustomField;
use App\CustomField\CustomFieldCollection;
use App\CustomField\CustomFieldQuery;
use App\CustomField\CustomFieldTargetEnum;
use App\Deal\Deal;
use App\Deal\DealCollection;
use App\Deal\DealEloquentModel;
use App\Deal\DealListFilters;
use App\Deal\DealStatusCategoryEnum;
use App\Deal\Properties\ContactId;
use App\Deal\Properties\CreatedAt;
use App\Deal\Properties\CustomerId;
use App\Deal\Properties\Id;
use App\Deal\Properties\LeadId;
use App\Deal\Properties\Name;
use App\Deal\Properties\OwnerId;
use App\Deal\Properties\Position;
use App\Deal\Properties\SourceId;
use App\Deal\Properties\StatusId;
use App\Deal\Properties\TeamId;
use App\Shared\Calculations\CalculateColumns;
use App\Shared\Calculations\CalculatedColumn;
use App\Shared\Calculations\ColumnCalculationEnum;
use App\Shared\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

final class FindDeal
{
    /**
     * Columns the deal list can sort by, mapped to database columns.
     *
     * @var array<string, string>
     */
    public const array SORTS = [
        'name' => 'name',
        'amount' => 'amount_in_cents',
        'probability' => 'probability',
        'currency' => 'currency',
        'expected_close_on' => 'expected_close_on',
        'closed_on' => 'closed_on',
        'created_at' => 'created_at',
        'updated_at' => 'updated_at',
    ];

    /** The board's order: each status column by its cards' positions. */
    public const string BOARD_SORT = 'position';

    /** The sorts that order deals by a choice's place in the team's list. */
    public const array CHOICE_SORTS = [
        'status' => 'status_id',
        'source' => 'source_id',
    ];

    /** The sorts that order deals by the name of what they point at. */
    public const array NAME_SORTS = ['customer', 'contact'];

    public static function byIdForTeam(?string $id, ?string $teamId): Deal
    {
        if ($id === null || $teamId === null) {
            return Deal::new();
        }

        return Deal::fromEloquentModel(self::query($teamId)->where(Id::getDatabaseTableColumnName(), $id)->first());
    }

    /**
     * How many deals the company has, whatever their status.
     */
    public static function countForCustomer(string $customerId, string $teamId): int
    {
        return self::query($teamId)->where(CustomerId::getDatabaseTableColumnName(), $customerId)->count();
    }

    /**
     * The deal a lead was converted into; the first when there are several,
     * and empty when there is none.
     */
    public static function forLead(string $leadId, string $teamId): Deal
    {
        return Deal::fromEloquentModel(
            self::query($teamId)
                ->where(LeadId::getDatabaseTableColumnName(), $leadId)
                ->oldest(CreatedAt::getDatabaseTableColumnName())
                ->orderBy(Id::getDatabaseTableColumnName())
                ->first(),
        );
    }

    /**
     * The contact's deals, newest first.
     */
    public static function forContact(string $contactId, string $teamId): DealCollection
    {
        $deals = self::query($teamId)
            ->where(ContactId::getDatabaseTableColumnName(), $contactId)
            ->orderByDesc(CreatedAt::getDatabaseTableColumnName())
            ->orderBy(Id::getDatabaseTableColumnName())
            ->get();

        return Deal::collect($deals->all(), 'fromEloquentModel');
    }

    /**
     * The open deal to show beside something else about a company, such as a
     * ticket: the contact's own newest one, or else the company's. Empty when
     * neither has one.
     */
    public static function openFor(?string $customerId, ?string $contactId, string $teamId): Deal
    {
        $parties = array_filter([
            ContactId::getDatabaseTableColumnName() => $contactId,
            CustomerId::getDatabaseTableColumnName() => $customerId,
        ]);

        foreach ($parties as $column => $id) {
            $deal = self::query($teamId)
                ->where($column, $id)
                ->whereIn(StatusId::getDatabaseTableColumnName(), DealStatusCategoryEnum::Open->statusIds())
                ->orderByDesc(CreatedAt::getDatabaseTableColumnName())
                ->orderBy(Id::getDatabaseTableColumnName())
                ->first();

            if ($deal !== null) {
                return Deal::fromEloquentModel($deal);
            }
        }

        return Deal::new();
    }

    /**
     * Whether the sort is one the deal list knows: one of SORTS,
     * CHOICE_SORTS or NAME_SORTS, or a custom field as `cf:<id>`.
     */
    public static function isKnownSort(string $sort, CustomFieldCollection $fields): bool
    {
        return array_key_exists($sort, self::SORTS)
            || array_key_exists($sort, self::CHOICE_SORTS)
            || in_array($sort, self::NAME_SORTS, true)
            || CustomFieldQuery::sortField($sort, $fields)->isNotNull();
    }

    /**
     * A page of the team's deals matching the filters, newest first unless
     * another sort is asked for. BOARD_SORT orders them by their place on
     * the board, newest first among equals.
     *
     * @param  'asc'|'desc'  $direction
     * @param  int|null  $page  The one in the address when it isn't given.
     * @return LengthAwarePaginator<int, Deal>
     */
    public static function paginateForTeam(
        string $teamId,
        DealListFilters $filters,
        string $sort = 'created_at',
        string $direction = 'desc',
        int $perPage = 50,
        ?int $page = null,
    ): LengthAwarePaginator {
        $fields = FindCustomField::listForTeam($teamId, CustomFieldTargetEnum::Deal);

        return self::filtered($teamId, $filters, $fields)
            ->tap(function (Builder $query) use ($fields, $sort, $direction): void {
                $customField = CustomFieldQuery::sortField($sort, $fields);

                if ($sort === self::BOARD_SORT) {
                    $query->orderBy(Position::getDatabaseTableColumnName());
                } elseif ($customField->isNotNull()) {
                    CustomFieldQuery::sort($query, $customField, $direction);
                } elseif (array_key_exists($sort, self::CHOICE_SORTS)) {
                    $query->orderBy(
                        ChoiceEloquentModel::query()
                            ->withoutGlobalScopes()
                            ->select('position')
                            ->whereColumn(Table::Choices->value.'.id', Table::Deals->value.'.'.self::CHOICE_SORTS[$sort]),
                        $direction,
                    );
                } elseif ($sort === 'customer') {
                    $query->orderBy(
                        CustomerEloquentModel::query()
                            ->withoutGlobalScopes()
                            ->select('name')
                            ->whereColumn(Table::Customers->value.'.id', Table::Deals->value.'.'.CustomerId::getDatabaseTableColumnName()),
                        $direction,
                    );
                } elseif ($sort === 'contact') {
                    foreach (['first_name', 'last_name'] as $column) {
                        $query->orderBy(
                            ContactEloquentModel::query()
                                ->withoutGlobalScopes()
                                ->select($column)
                                ->whereColumn(Table::Contacts->value.'.id', Table::Deals->value.'.'.ContactId::getDatabaseTableColumnName()),
                            $direction,
                        );
                    }
                } elseif (array_key_exists($sort, self::SORTS)) {
                    $query->orderBy(self::SORTS[$sort], $direction);
                }
            })
            ->orderByDesc(CreatedAt::getDatabaseTableColumnName())
            ->orderBy(Id::getDatabaseTableColumnName())
            ->paginate($perPage, page: $page)
            ->withQueryString()
            ->through(fn (DealEloquentModel $model): Deal => Deal::fromEloquentModel($model));
    }

    /**
     * The names of the team's companies and contacts the deals are with, by
     * id: a contact's is their full name.
     *
     * @param  iterable<Deal>  $deals
     * @return array{customers: array<string, string>, contacts: array<string, string>}
     */
    public static function partyNamesForTeam(string $teamId, iterable $deals): array
    {
        $customerIds = [];
        $contactIds = [];

        foreach ($deals as $deal) {
            $customerIds[] = $deal->getCustomerId()->toNullableString();
            $contactIds[] = $deal->getContactId()->toNullableString();
        }

        $customerIds = array_values(array_unique(array_filter($customerIds)));
        $contactIds = array_values(array_unique(array_filter($contactIds)));

        return [
            'customers' => $customerIds === [] ? [] : CustomerEloquentModel::query()
                ->withoutGlobalScopes()
                ->where('team_id', $teamId)
                ->whereKey($customerIds)
                ->get(['id', 'name'])
                ->mapWithKeys(fn (CustomerEloquentModel $customer): array => [$customer->id => $customer->name])
                ->all(),
            'contacts' => $contactIds === [] ? [] : ContactEloquentModel::query()
                ->withoutGlobalScopes()
                ->where('team_id', $teamId)
                ->whereKey($contactIds)
                ->get(['id', 'first_name', 'last_name'])
                ->mapWithKeys(fn (ContactEloquentModel $contact): array => [$contact->id => trim($contact->first_name.' '.$contact->last_name)])
                ->all(),
        ];
    }

    /**
     * Figures for the deal list's footer, worked out over every deal the
     * list's search and filters match. A column the list can't work a figure
     * out for, or a figure that makes no sense for it, is left out. Amounts
     * are added up whatever their currency.
     *
     * @param  array<string, ColumnCalculationEnum>  $calculations  By column id.
     * @return array<string, int|float|string|null>
     */
    public static function calculateForTeam(string $teamId, DealListFilters $filters, array $calculations): array
    {
        $fields = FindCustomField::listForTeam($teamId, CustomFieldTargetEnum::Deal);
        $query = self::filtered($teamId, $filters, $fields);
        $columns = self::calculatedColumns($fields);
        $asked = [];

        foreach ($calculations as $columnId => $calculation) {
            $column = $columns[$columnId] ?? null;

            if ($column !== null && $calculation->appliesTo($column->kind)) {
                $asked[$columnId] = [$column, $calculation];
            }
        }

        return CalculateColumns::over($query, $asked);
    }

    /**
     * The deal list's columns a figure can be worked out for, by the list's
     * column id. The weighted amount is the amount times its probability.
     *
     * @return array<string, CalculatedColumn>
     */
    private static function calculatedColumns(CustomFieldCollection $fields): array
    {
        $columns = [
            'name' => CalculatedColumn::text('name'),
            'status' => CalculatedColumn::text('status_id'),
            'customer' => CalculatedColumn::text('customer_id'),
            'contact' => CalculatedColumn::text('contact_id'),
            'amount' => CalculatedColumn::number('amount_in_cents / 100.0'),
            'weighted_amount' => CalculatedColumn::number('amount_in_cents * probability / 10000.0'),
            'probability' => CalculatedColumn::number('probability'),
            'currency' => CalculatedColumn::text('currency'),
            'source' => CalculatedColumn::text('source_id'),
            'owner' => CalculatedColumn::text('owner_id'),
            'expected_close_on' => CalculatedColumn::date('expected_close_on'),
            'closed_on' => CalculatedColumn::date('closed_on'),
            'created_at' => CalculatedColumn::date('created_at'),
            'updated_at' => CalculatedColumn::date('updated_at'),
        ];

        foreach ($fields as $field) {
            $columns[CustomFieldQuery::SORT_PREFIX.$field->getId()->toString()] = CustomFieldQuery::calculatedColumn($field);
        }

        return $columns;
    }

    /**
     * The team's deals matching the list's search and filters, in no
     * particular order. The search looks at the deal's name and its
     * company's and contact's names and the contact's email address.
     *
     * @return Builder<DealEloquentModel>
     */
    private static function filtered(string $teamId, DealListFilters $filters, CustomFieldCollection $fields): Builder
    {
        return self::query($teamId)
            ->when($filters->search, fn (Builder $query, string $search) => $query->where(fn (Builder $query) => $query
                ->where(Table::Deals->value.'.'.Name::getDatabaseTableColumnName(), 'ilike', "%{$search}%")
                ->orWhereIn(CustomerId::getDatabaseTableColumnName(), CustomerEloquentModel::query()
                    ->withoutGlobalScopes()
                    ->select('id')
                    ->where('team_id', $teamId)
                    ->where('name', 'ilike', "%{$search}%"))
                ->orWhereIn(ContactId::getDatabaseTableColumnName(), ContactEloquentModel::query()
                    ->withoutGlobalScopes()
                    ->select('id')
                    ->where('team_id', $teamId)
                    ->where(fn (Builder $query) => $query
                        ->where('first_name', 'ilike', "%{$search}%")
                        ->orWhere('last_name', 'ilike', "%{$search}%")
                        ->orWhere('email', 'ilike', "%{$search}%")))))
            ->when($filters->statusId, fn (Builder $query, string $statusId) => $query->where(StatusId::getDatabaseTableColumnName(), $statusId))
            ->when($filters->sourceId, fn (Builder $query, string $sourceId) => $query->where(SourceId::getDatabaseTableColumnName(), $sourceId))
            ->when($filters->customerId, fn (Builder $query, string $customerId) => $query->where(CustomerId::getDatabaseTableColumnName(), $customerId))
            ->when($filters->ownerId === DealListFilters::NOBODY, fn (Builder $query) => $query->whereNull(OwnerId::getDatabaseTableColumnName()))
            ->when($filters->ownerId !== null && $filters->ownerId !== DealListFilters::NOBODY, fn (Builder $query) => $query->where(OwnerId::getDatabaseTableColumnName(), $filters->ownerId))
            ->tap(function (Builder $query) use ($fields, $filters): void {
                foreach ($fields as $field) {
                    $value = $filters->customFields[$field->getId()->toString()] ?? null;

                    if ($value !== null) {
                        CustomFieldQuery::filter($query, $field, $value);
                    }
                }
            });
    }

    /**
     * @return Builder<DealEloquentModel>
     */
    private static function query(string $teamId): Builder
    {
        return DealEloquentModel::query()
            ->withoutGlobalScopes()
            ->where(TeamId::getDatabaseTableColumnName(), $teamId);
    }
}
