<?php

declare(strict_types=1);

namespace App\Service\Actions;

use App\Customer\Properties\Name as CustomerName;
use App\CustomField\Actions\FindCustomField;
use App\CustomField\CustomFieldCollection;
use App\CustomField\CustomFieldQuery;
use App\CustomField\CustomFieldTargetEnum;
use App\Service\Properties\ArchivedAt;
use App\Service\Properties\AutoRenew;
use App\Service\Properties\CustomerId;
use App\Service\Properties\Id;
use App\Service\Properties\Name;
use App\Service\Properties\RateId;
use App\Service\Properties\ShortName;
use App\Service\Properties\Status;
use App\Service\Properties\TeamId;
use App\Service\Service;
use App\Service\ServiceCollection;
use App\Service\ServiceEloquentModel;
use App\Service\ServiceLifecycleEnum;
use App\Service\ServiceListFilters;
use App\Shared\Calculations\CalculateColumns;
use App\Shared\Calculations\CalculatedColumn;
use App\Shared\Calculations\ColumnCalculationEnum;
use App\Shared\Table;
use App\Team\Scopes\CurrentTeamScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

final class FindService
{
    /**
     * The columns the services list can sort by, and the column each sorts on.
     *
     * @var array<string, string>
     */
    public const array SORTS = [
        'name' => 'services.name',
        'short_name' => 'services.short_name',
        'quantity' => 'services.quantity',
        'status' => 'services.status',
        'auto_renew' => 'services.auto_renew',
        'billing_starts_on' => 'services.billing_starts_on',
        'ends_on' => 'services.ends_on',
        'created_at' => 'services.created_at',
        'updated_at' => 'services.updated_at',
    ];

    /**
     * The sorts by the name of a record the service points at, and the
     * table and column of the service that point at it.
     *
     * @var array<string, array{Table, string}>
     */
    private const array SORTS_BY_NAME = [
        'customer' => [Table::Customers, 'customer_id'],
        'rate' => [Table::Rates, 'rate_id'],
        'location' => [Table::Locations, 'location_id'],
    ];

    /**
     * Whether the services list can sort by `$sort`: one of its columns, or
     * one of the team's service custom fields as `cf:<id>`.
     */
    public static function sorts(string $sort, CustomFieldCollection $fields): bool
    {
        return array_key_exists($sort, self::SORTS)
            || array_key_exists($sort, self::SORTS_BY_NAME)
            || CustomFieldQuery::sortField($sort, $fields)->isNotNull();
    }

    /**
     * A page of the team's services that the filters match, for a services
     * list. With no lifecycle given, archived services are left out.
     *
     * @return LengthAwarePaginator<int, Service>
     */
    public static function paginateForTeam(
        string $teamId,
        ServiceListFilters $filters = new ServiceListFilters,
        string $sort = 'name',
        string $direction = 'asc',
        int $perPage = 50,
    ): LengthAwarePaginator {
        $services = Table::Services->value;
        $direction = $direction === 'desc' ? 'desc' : 'asc';
        $fields = $filters->customFields === [] && ! str_starts_with($sort, CustomFieldQuery::SORT_PREFIX)
            ? CustomFieldCollection::make()
            : FindCustomField::listForTeam($teamId, CustomFieldTargetEnum::Service);

        return self::filtered($teamId, $filters, $fields)
            ->tap(function (Builder $query) use ($fields, $sort, $direction, $services): void {
                $customField = CustomFieldQuery::sortField($sort, $fields);

                if ($customField->isNotNull()) {
                    CustomFieldQuery::sort($query, $customField, $direction);
                } elseif (array_key_exists($sort, self::SORTS_BY_NAME)) {
                    [$table, $column] = self::SORTS_BY_NAME[$sort];
                    $query->orderBy(DB::table($table->value)->select('name')->whereColumn("{$table->value}.id", "{$services}.{$column}"), $direction);
                } else {
                    $query->orderBy(self::SORTS[$sort] ?? self::SORTS['name'], $direction);
                }
            })
            ->orderBy(Name::getDatabaseTableColumnNameWithTable($services))
            ->orderBy(Id::getDatabaseTableColumnNameWithTable($services))
            ->paginate($perPage)
            ->withQueryString()
            ->through(fn (ServiceEloquentModel $model): Service => Service::fromEloquentModel($model));
    }

    /**
     * Figures for a services list's footer, worked out over every service
     * its filters match. A column the list can't work a figure out for, or a
     * figure that makes no sense for it, is left out.
     *
     * @param  array<string, ColumnCalculationEnum>  $calculations  By column id.
     * @return array<string, int|float|string|null>
     */
    public static function calculateForTeam(string $teamId, ServiceListFilters $filters, array $calculations): array
    {
        $fields = FindCustomField::listForTeam($teamId, CustomFieldTargetEnum::Service);
        $query = self::filtered($teamId, $filters, $fields);
        $columns = self::calculatedColumns($fields, $query->getModel()->getConnection()->getDriverName());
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
     * Some of the team's services by id.
     *
     * @param  list<string>  $ids
     */
    public static function byIdsForTeam(string $teamId, array $ids): ServiceCollection
    {
        return Service::collect(self::query($teamId)->whereIn(Id::getDatabaseTableColumnName(), $ids)->get()->all(), 'fromEloquentModel');
    }

    public static function byIdForTeam(?string $id, ?string $teamId): Service
    {
        if ($id === null || $teamId === null) {
            return Service::new();
        }

        return Service::fromEloquentModel(self::query($teamId)->where(Id::getDatabaseTableColumnName(), $id)->first());
    }

    /**
     * How many of the customer's services are archived.
     */
    public static function countArchivedForCustomer(string $customerId, string $teamId): int
    {
        return self::query($teamId)
            ->where(CustomerId::getDatabaseTableColumnName(), $customerId)
            ->whereNotNull(ArchivedAt::getDatabaseTableColumnName())
            ->count();
    }

    public static function forCustomer(string $customerId, string $teamId): ServiceCollection
    {
        $models = self::query($teamId)
            ->where(CustomerId::getDatabaseTableColumnName(), $customerId)
            ->orderBy(Name::getDatabaseTableColumnName())
            ->get();

        return Service::collect($models->all(), 'fromEloquentModel');
    }

    /**
     * The team's services that the filters match, in no particular order.
     * The search looks at the name, the short name and the company's name.
     *
     * @return Builder<ServiceEloquentModel>
     */
    private static function filtered(string $teamId, ServiceListFilters $filters, CustomFieldCollection $fields): Builder
    {
        $services = Table::Services->value;

        return self::query($teamId)
            ->when($filters->search, fn (Builder $query, string $search) => $query->where(fn (Builder $query) => $query
                ->where(Name::getDatabaseTableColumnNameWithTable($services), 'like', "%{$search}%")
                ->orWhere(ShortName::getDatabaseTableColumnNameWithTable($services), 'like', "%{$search}%")
                ->orWhereIn(CustomerId::getDatabaseTableColumnNameWithTable($services), DB::table(Table::Customers->value)
                    ->select('id')
                    ->where(CustomerName::getDatabaseTableColumnName(), 'like', "%{$search}%"))))
            ->tap(fn (Builder $query) => match ($filters->lifecycle) {
                null => $query->whereNull(ArchivedAt::getDatabaseTableColumnNameWithTable($services)),
                ServiceLifecycleEnum::Archived => $query->whereNotNull(ArchivedAt::getDatabaseTableColumnNameWithTable($services)),
                default => $query
                    ->whereNull(ArchivedAt::getDatabaseTableColumnNameWithTable($services))
                    ->where(Status::getDatabaseTableColumnNameWithTable($services), $filters->lifecycle->value),
            })
            ->when($filters->rateId, fn (Builder $query, string $rateId) => $query->where(RateId::getDatabaseTableColumnNameWithTable($services), $rateId))
            ->when($filters->customerId, fn (Builder $query, string $customerId) => $query->where(CustomerId::getDatabaseTableColumnNameWithTable($services), $customerId))
            ->when($filters->autoRenew !== null, fn (Builder $query) => $query->where(AutoRenew::getDatabaseTableColumnNameWithTable($services), $filters->autoRenew))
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
     * The services list's columns a figure can be worked out for, by the
     * list's column id.
     *
     * @return array<string, CalculatedColumn>
     */
    private static function calculatedColumns(CustomFieldCollection $fields, string $driver): array
    {
        $columns = [
            'name' => CalculatedColumn::text('name'),
            'short_name' => CalculatedColumn::text('short_name'),
            'customer' => CalculatedColumn::text('customer_id'),
            'rate' => CalculatedColumn::text('rate_id'),
            'quantity' => CalculatedColumn::number('quantity'),
            'status' => CalculatedColumn::text('status'),
            'auto_renew' => CalculatedColumn::boolean('auto_renew'),
            'billing_starts_on' => CalculatedColumn::date('billing_starts_on'),
            'ends_on' => CalculatedColumn::date('ends_on'),
            'location' => CalculatedColumn::text('location_id'),
            'created_at' => CalculatedColumn::date('created_at'),
            'updated_at' => CalculatedColumn::date('updated_at'),
        ];

        foreach ($fields as $field) {
            $columns[CustomFieldQuery::SORT_PREFIX.$field->getId()->toString()] = CustomFieldQuery::calculatedColumn($field, $driver);
        }

        return $columns;
    }

    /**
     * @return Builder<ServiceEloquentModel>
     */
    private static function query(string $teamId): Builder
    {
        return ServiceEloquentModel::query()
            ->withoutGlobalScope(CurrentTeamScope::class)
            ->where(TeamId::getDatabaseTableColumnNameWithTable(Table::Services->value), $teamId);
    }
}
