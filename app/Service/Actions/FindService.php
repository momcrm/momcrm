<?php

declare(strict_types=1);

namespace App\Service\Actions;

use App\Customer\Properties\Name as CustomerName;
use App\Location\LocationEloquentModel;
use App\Rate\RateEloquentModel;
use App\Service\Properties\ArchivedAt;
use App\Service\Properties\AutoRenew;
use App\Service\Properties\CustomerId;
use App\Service\Properties\Id;
use App\Service\Properties\LocationId;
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
        'customer' => 'customers.name',
        'quantity' => 'services.quantity',
        'status' => 'services.status',
        'auto_renew' => 'services.auto_renew',
        'billing_starts_on' => 'services.billing_starts_on',
        'ends_on' => 'services.ends_on',
        'created_at' => 'services.created_at',
        'updated_at' => 'services.updated_at',
    ];

    /** Sorts by the name of the service's rate. */
    public const string SORT_BY_RATE = 'rate';

    /** Sorts by the name of the service's location. */
    public const string SORT_BY_LOCATION = 'location';

    /**
     * Whether the services list can sort by `$sort`.
     */
    public static function sorts(string $sort): bool
    {
        return array_key_exists($sort, self::SORTS) || in_array($sort, [self::SORT_BY_RATE, self::SORT_BY_LOCATION], true);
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

        return self::filtered($teamId, $filters)
            ->tap(fn (Builder $query) => match ($sort) {
                self::SORT_BY_RATE => $query->orderBy(
                    RateEloquentModel::query()
                        ->withoutGlobalScope(CurrentTeamScope::class)
                        ->select('name')
                        ->whereColumn(Table::Rates->value.'.id', RateId::getDatabaseTableColumnNameWithTable($services)),
                    $direction,
                ),
                self::SORT_BY_LOCATION => $query->orderBy(
                    LocationEloquentModel::query()
                        ->withoutGlobalScope(CurrentTeamScope::class)
                        ->select('name')
                        ->whereColumn(Table::Locations->value.'.id', LocationId::getDatabaseTableColumnNameWithTable($services)),
                    $direction,
                ),
                default => $query->orderBy(self::SORTS[$sort] ?? self::SORTS['name'], $direction),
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
        $columns = self::calculatedColumns();
        $asked = [];

        foreach ($calculations as $columnId => $calculation) {
            $column = $columns[$columnId] ?? null;

            if ($column !== null && $calculation->appliesTo($column->kind)) {
                $asked[$columnId] = [$column, $calculation];
            }
        }

        return CalculateColumns::over(self::filtered($teamId, $filters), $asked);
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
     * The team's services that the filters match, each row a service's own
     * columns. The search looks at the name, the short name and the
     * company's name.
     *
     * @return Builder<ServiceEloquentModel>
     */
    private static function filtered(string $teamId, ServiceListFilters $filters): Builder
    {
        $services = Table::Services->value;
        $customers = Table::Customers->value;

        return self::query($teamId)
            ->join($customers, "{$customers}.id", '=', CustomerId::getDatabaseTableColumnNameWithTable($services))
            ->select("{$services}.*")
            ->when($filters->search, fn (Builder $query, string $search) => $query->where(fn (Builder $query) => $query
                ->where(Name::getDatabaseTableColumnNameWithTable($services), 'like', "%{$search}%")
                ->orWhere(ShortName::getDatabaseTableColumnNameWithTable($services), 'like', "%{$search}%")
                ->orWhere(CustomerName::getDatabaseTableColumnNameWithTable($customers), 'like', "%{$search}%")))
            ->tap(fn (Builder $query) => match ($filters->lifecycle) {
                null => $query->whereNull(ArchivedAt::getDatabaseTableColumnNameWithTable($services)),
                ServiceLifecycleEnum::Archived => $query->whereNotNull(ArchivedAt::getDatabaseTableColumnNameWithTable($services)),
                default => $query
                    ->whereNull(ArchivedAt::getDatabaseTableColumnNameWithTable($services))
                    ->where(Status::getDatabaseTableColumnNameWithTable($services), $filters->lifecycle->value),
            })
            ->when($filters->rateId, fn (Builder $query, string $rateId) => $query->where(RateId::getDatabaseTableColumnNameWithTable($services), $rateId))
            ->when($filters->customerId, fn (Builder $query, string $customerId) => $query->where(CustomerId::getDatabaseTableColumnNameWithTable($services), $customerId))
            ->when($filters->autoRenew !== null, fn (Builder $query) => $query->where(AutoRenew::getDatabaseTableColumnNameWithTable($services), $filters->autoRenew));
    }

    /**
     * The services list's columns a figure can be worked out for, by the
     * list's column id.
     *
     * @return array<string, CalculatedColumn>
     */
    private static function calculatedColumns(): array
    {
        return [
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
