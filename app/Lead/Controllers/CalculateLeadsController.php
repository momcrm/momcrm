<?php

declare(strict_types=1);

namespace App\Lead\Controllers;

use App\CustomField\Actions\FindCustomField;
use App\CustomField\CustomFieldTargetEnum;
use App\Lead\Actions\FindLead;
use App\Lead\LeadListFilters;
use App\Shared\Calculations\ColumnCalculationEnum;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The figures the leads list's footer shows under its columns, over every
 * lead its search and filters match: `calc[<column id>]=<figure>` alongside
 * the list's own query string.
 */
final class CalculateLeadsController
{
    public function __invoke(Request $request): JsonResponse
    {
        $teamId = (string) $request->user()?->current_team_id;
        $filters = LeadListFilters::fromRequest($request, FindCustomField::listForTeam($teamId, CustomFieldTargetEnum::Lead));
        $asked = $request->query('calc');
        $calculations = [];

        foreach (is_array($asked) ? $asked : [] as $columnId => $calculation) {
            $known = is_string($calculation) ? ColumnCalculationEnum::tryFrom($calculation) : null;

            if ($known !== null) {
                $calculations[(string) $columnId] = $known;
            }
        }

        return response()->json([
            'values' => (object) FindLead::calculateForTeam($teamId, $filters, $calculations),
        ]);
    }
}
