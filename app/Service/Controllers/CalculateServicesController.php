<?php

declare(strict_types=1);

namespace App\Service\Controllers;

use App\Service\Actions\FindService;
use App\Service\ServiceListFilters;
use App\Shared\Calculations\ColumnCalculationEnum;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The figures a services list's footer shows under its columns, over every
 * service its search and filters match: `calc[<column id>]=<figure>`
 * alongside the list's own query string. `customer=<id>` narrows it to one
 * company's services, for its Services tab.
 */
final class CalculateServicesController
{
    public function __invoke(Request $request): JsonResponse
    {
        $asked = $request->query('calc');
        $calculations = [];

        foreach (is_array($asked) ? $asked : [] as $columnId => $calculation) {
            $known = is_string($calculation) ? ColumnCalculationEnum::tryFrom($calculation) : null;

            if ($known !== null) {
                $calculations[(string) $columnId] = $known;
            }
        }

        return response()->json([
            'values' => (object) FindService::calculateForTeam(
                (string) $request->user()?->current_team_id,
                ServiceListFilters::fromRequest($request),
                $calculations,
            ),
        ]);
    }
}
