<?php

declare(strict_types=1);

namespace App\Service;

use App\Service\Actions\FindService;
use Illuminate\Http\Request;

/**
 * What a page with a services list sends: a page of services as the list
 * shows them, and the search, filters and sort it was asked for. Both the
 * Services page and a company's Services tab send it.
 */
final class ServiceListPage
{
    /**
     * A page of the team's services, narrowed to one company's when
     * `$customerId` is given. The sort is read from the query string; with
     * none, or one the list doesn't know, it is by name.
     *
     * @return array{services: mixed, filters: array<string, mixed>}
     */
    public static function props(Request $request, string $teamId, ?string $customerId = null): array
    {
        $filters = ServiceListFilters::fromRequest($request);
        $filters = $customerId === null ? $filters : $filters->forCustomer($customerId);
        $sort = $request->string('sort')->toString();
        $sort = FindService::sorts($sort) ? $sort : 'name';
        $direction = $request->query('direction') === 'desc' ? 'desc' : 'asc';

        $services = FindService::paginateForTeam($teamId, $filters, $sort, $direction);
        $rows = ServiceCollection::make($services->items())->toListItems();

        return [
            'services' => $services->through(fn (Service $service, int $index): array => $rows[$index]),
            'filters' => [
                ...$filters->toArray(),
                'sort' => $sort,
                'direction' => $direction,
            ],
        ];
    }
}
