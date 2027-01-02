<?php

declare(strict_types=1);

namespace App\Customer\Actions;

use App\Customer\Customer;
use App\Customer\CustomerBillingTypeEnum;
use App\Customer\CustomerCollection;
use App\Customer\CustomerEloquentModel;
use App\Customer\CustomerRelationship;
use App\Customer\CustomerStatusEnum;
use App\Customer\Properties\BillingType;
use App\Customer\Properties\CreatedAt;
use App\Customer\Properties\Currency;
use App\Customer\Properties\DaysToPay;
use App\Customer\Properties\Email;
use App\Customer\Properties\Id;
use App\Customer\Properties\Name;
use App\Customer\Properties\Prefix;
use App\Customer\Properties\Status;
use App\Customer\Properties\TeamId;
use App\Customer\Properties\TypeId;
use App\CustomField\Actions\FindCustomField;
use App\CustomField\CustomFieldCollection;
use App\CustomField\CustomFieldQuery;
use App\CustomField\CustomFieldTargetEnum;
use App\Service\Properties\ArchivedAt as ServiceArchivedAt;
use App\Shared\Calculations\CalculateColumns;
use App\Shared\Calculations\CalculatedColumn;
use App\Shared\Calculations\ColumnCalculationEnum;
use App\Shared\CurrencyEnum;
use App\Team\Scopes\CurrentTeamScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

final class FindCustomer
{
    /**
     * Columns the customer list can sort by, mapped to database columns.
     *
     * @var array<string, string>
     */
    public const array SORTS = [
        'name' => 'name',
        'number' => 'number',
        'prefix' => 'prefix',
        'email' => 'email',
        'status' => 'status',
        'billing_type' => 'billing_type',
        'contacts_count' => 'contacts_count',
        'services_count' => 'services_count',
        'created_at' => 'created_at',
        'updated_at' => 'updated_at',
    ];

    public static function byIdForTeam(?string $id, ?string $teamId): Customer
    {
        if ($id === null || $teamId === null) {
            return Customer::new();
        }

        return Customer::fromEloquentModel(self::query($teamId)->where(Id::getDatabaseTableColumnName(), $id)->first());
    }

    /**
     * The team's customer with exactly this name, whatever its letter case;
     * the oldest when several share it. Empty when there is none.
     */
    public static function byNameForTeam(?string $name, string $teamId): Customer
    {
        $name = mb_strtolower(mb_trim((string) $name));

        if ($name === '') {
            return Customer::new();
        }

        return Customer::fromEloquentModel(
            self::query($teamId)
                ->whereRaw('LOWER(name) = ?', [$name])
                ->oldest(CreatedAt::getDatabaseTableColumnName())
                ->orderBy(Id::getDatabaseTableColumnName())
                ->first(),
        );
    }

    /**
     * A page of the team's customers with their contact and service counts,
     * by name unless another sort is asked for: one of SORTS, or a custom
     * field as `cf:<id>`.
     *
     * @param  array<string, string>  $customFields  Filters on custom fields, by field id.
     * @param  'asc'|'desc'  $direction
     * @param  int|null  $page  The one in the address when it isn't given.
     * @return LengthAwarePaginator<int, Customer>
     */
    public static function paginateForTeam(
        string $teamId,
        ?string $search = null,
        ?string $typeId = null,
        ?CustomerBillingTypeEnum $billingType = null,
        ?CustomerStatusEnum $status = null,
        int $perPage = 25,
        array $customFields = [],
        string $sort = 'name',
        string $direction = 'asc',
        ?int $page = null,
    ): LengthAwarePaginator {
        $fields = $customFields === [] && ! str_starts_with($sort, CustomFieldQuery::SORT_PREFIX)
            ? CustomFieldCollection::make()
            : FindCustomField::listForTeam($teamId, CustomFieldTargetEnum::Customer);

        return self::filtered($teamId, $search, $typeId, $billingType, $status, $customFields, $fields)
            ->tap(function (Builder $query) use ($fields, $sort, $direction): void {
                $customField = CustomFieldQuery::sortField($sort, $fields);

                if ($customField->isNotNull()) {
                    CustomFieldQuery::sort($query, $customField, $direction);
                } elseif ($sort !== 'name' && array_key_exists($sort, self::SORTS)) {
                    $query->orderBy(self::SORTS[$sort], $direction);
                }
            })
            ->orderBy(Name::getDatabaseTableColumnName(), $sort === 'name' ? $direction : 'asc')
            ->paginate($perPage, page: $page)
            ->withQueryString()
            ->through(fn (CustomerEloquentModel $model): Customer => Customer::fromEloquentModel($model));
    }

    /**
     * Figures for the customer list's footer, worked out over every customer
     * the list's search and filters match. A column the list can't work a
     * figure out for, or a figure that makes no sense for it, is left out.
     *
     * @param  array<string, string>  $customFields  Filters on custom fields, by field id.
     * @param  array<string, ColumnCalculationEnum>  $calculations  By column id: one of the columns calculatedColumns() names.
     * @return array<string, int|float|string|null>
     */
    public static function calculateForTeam(
        string $teamId,
        ?string $search = null,
        ?string $typeId = null,
        ?CustomerBillingTypeEnum $billingType = null,
        ?CustomerStatusEnum $status = null,
        array $customFields = [],
        array $calculations = [],
    ): array {
        $fields = FindCustomField::listForTeam($teamId, CustomFieldTargetEnum::Customer);
        $query = self::filtered($teamId, $search, $typeId, $billingType, $status, $customFields, $fields);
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
     * The customer list's columns a figure can be worked out for, by the
     * list's column id. Balance and credit come from other tables, so they
     * have none.
     *
     * @return array<string, CalculatedColumn>
     */
    private static function calculatedColumns(CustomFieldCollection $fields): array
    {
        $columns = [
            'name' => CalculatedColumn::text('name'),
            'number' => CalculatedColumn::number('number'),
            'prefix' => CalculatedColumn::text('prefix'),
            'type' => CalculatedColumn::text('type_id'),
            'billing_type' => CalculatedColumn::text('billing_type'),
            'status' => CalculatedColumn::text('status'),
            'email' => CalculatedColumn::text('email'),
            'phone' => CalculatedColumn::text('phone'),
            'website' => CalculatedColumn::text('website'),
            'tax_id' => CalculatedColumn::text('tax_id'),
            'services_count' => CalculatedColumn::number('services_count'),
            'contacts_count' => CalculatedColumn::number('contacts_count'),
            'created_at' => CalculatedColumn::date('created_at'),
            'updated_at' => CalculatedColumn::date('updated_at'),
        ];

        foreach ($fields as $field) {
            $columns[CustomFieldQuery::SORT_PREFIX.$field->getId()->toString()] = CustomFieldQuery::calculatedColumn($field);
        }

        return $columns;
    }

    /**
     * The team's customers matching the list's search and filters, with
     * their contact and service counts, in no particular order.
     *
     * @param  array<string, string>  $customFields  Filters on custom fields, by field id.
     * @return Builder<CustomerEloquentModel>
     */
    private static function filtered(
        string $teamId,
        ?string $search,
        ?string $typeId,
        ?CustomerBillingTypeEnum $billingType,
        ?CustomerStatusEnum $status,
        array $customFields,
        CustomFieldCollection $fields,
    ): Builder {
        return self::query($teamId)
            ->when($search, fn ($query, string $search) => $query->where(fn ($query) => $query
                ->where(Name::getDatabaseTableColumnName(), 'ilike', "%{$search}%")
                ->orWhere(Prefix::getDatabaseTableColumnName(), 'ilike', "%{$search}%")
                ->orWhere(Email::getDatabaseTableColumnName(), 'ilike', "%{$search}%")))
            ->when($typeId, fn ($query, string $typeId) => $query->where(TypeId::getDatabaseTableColumnName(), $typeId))
            ->when($billingType, fn ($query, CustomerBillingTypeEnum $billingType) => $query->where(BillingType::getDatabaseTableColumnName(), $billingType->value))
            ->when($status, fn ($query, CustomerStatusEnum $status) => $query->where(Status::getDatabaseTableColumnName(), $status->value))
            ->tap(function (Builder $query) use ($fields, $customFields): void {
                foreach ($fields as $field) {
                    $value = $customFields[$field->getId()->toString()] ?? null;

                    if ($value !== null) {
                        CustomFieldQuery::filter($query, $field, $value);
                    }
                }
            })
            ->withCount([CustomerRelationship::Contacts->value, CustomerRelationship::Services->value => fn (Builder $query) => $query->whereNull(ServiceArchivedAt::getDatabaseTableColumnName())]);
    }

    /**
     * Some of the team's customers by id, by name.
     *
     * @param  array<int, string>  $ids
     */
    public static function byIdsForTeam(string $teamId, array $ids): CustomerCollection
    {
        return Customer::collect(self::query($teamId)
            ->whereIn(Id::getDatabaseTableColumnName(), $ids)
            ->orderBy(Name::getDatabaseTableColumnName())
            ->get()
            ->all());
    }

    /**
     * Customers by id, keyed by id, whichever team they belong to; for work
     * that spans teams, such as the monthly invoice run.
     *
     * @param  list<string>  $ids
     * @return array<string, Customer>
     */
    public static function byIdsForTeams(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        return CustomerEloquentModel::query()
            ->withoutGlobalScopes()
            ->whereKey($ids)
            ->get()
            ->mapWithKeys(fn (CustomerEloquentModel $model): array => [$model->id => Customer::fromEloquentModel($model)])
            ->all();
    }

    /**
     * Every customer in the team as id/name pairs, for pickers. A customer
     * with a prefix is named "PREFIX · Name" so it can be found by either.
     *
     * @return Collection<int, array{id: string, name: string}>
     */
    public static function optionsForTeam(string $teamId): Collection
    {
        return self::query($teamId)
            ->orderBy(Name::getDatabaseTableColumnName())
            ->get([Id::getDatabaseTableColumnName(), Name::getDatabaseTableColumnName(), Prefix::getDatabaseTableColumnName()])
            ->map(fn (CustomerEloquentModel $customer): array => [
                'id' => $customer->id,
                'name' => $customer->prefix === null ? $customer->name : "{$customer->prefix} · {$customer->name}",
            ]);
    }

    /**
     * Each customer's own days to pay, keyed by id; null for those who go
     * by their team's.
     *
     * @param  list<string>  $ids
     * @return array<string, ?int>
     */
    public static function daysToPayByIds(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        return CustomerEloquentModel::query()
            ->withoutGlobalScopes()
            ->whereKey($ids)
            ->get([Id::getDatabaseTableColumnName(), DaysToPay::getDatabaseTableColumnName()])
            ->mapWithKeys(fn (CustomerEloquentModel $customer): array => [$customer->id => $customer->days_to_pay])
            ->all();
    }

    /**
     * The currency each customer is billed in, keyed by id, whichever team
     * they belong to; for pricing services already read for a team.
     *
     * @param  list<string>  $ids
     * @return array<string, CurrencyEnum>
     */
    public static function currenciesByIds(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        return CustomerEloquentModel::query()
            ->withoutGlobalScopes()
            ->whereKey($ids)
            ->get([Id::getDatabaseTableColumnName(), Currency::getDatabaseTableColumnName()])
            ->mapWithKeys(fn (CustomerEloquentModel $customer): array => [$customer->id => CurrencyEnum::tryFrom($customer->currency) ?? CurrencyEnum::default()])
            ->all();
    }

    /**
     * @return Builder<CustomerEloquentModel>
     */
    private static function query(string $teamId): Builder
    {
        return CustomerEloquentModel::query()
            ->withoutGlobalScope(CurrentTeamScope::class)
            ->where(TeamId::getDatabaseTableColumnName(), $teamId);
    }
}
