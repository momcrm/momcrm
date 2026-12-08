<?php

declare(strict_types=1);

namespace App\Deal\Controllers;

use App\CustomField\Actions\FindCustomField;
use App\CustomField\CustomFieldTargetEnum;
use App\Deal\Actions\FindDeal;
use App\Deal\DealListFilters;
use App\Shared\Calculations\ColumnCalculationEnum;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The figures the deals list's footer shows under its columns, over every
 * deal its search and filters match: `calc[<column id>]=<figure>` alongside
 * the list's own query string.
 */
final class CalculateDealsController
{
    public function __invoke(Request $request): JsonResponse
    {
        $teamId = (string) $request->user()?->current_team_id;
        $filters = DealListFilters::fromRequest($request, FindCustomField::listForTeam($teamId, CustomFieldTargetEnum::Deal));
        $asked = $request->query('calc');
        $calculations = [];

        foreach (is_array($asked) ? $asked : [] as $columnId => $calculation) {
            $known = is_string($calculation) ? ColumnCalculationEnum::tryFrom($calculation) : null;

            if ($known !== null) {
                $calculations[(string) $columnId] = $known;
            }
        }

        return response()->json([
            'values' => (object) FindDeal::calculateForTeam($teamId, $filters, $calculations),
        ]);
    }
}
