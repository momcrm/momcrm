<?php

declare(strict_types=1);

namespace App\Customer\Controllers;

use App\Customer\Actions\FindCustomer;
use App\Customer\CustomerListFilters;
use App\CustomField\Actions\FindCustomField;
use App\CustomField\CustomFieldTargetEnum;
use App\Shared\Calculations\ColumnCalculationEnum;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The figures the companies list's footer shows under its columns, over
 * every company its search and filters match: `calc[<column id>]=<figure>`
 * alongside the list's own query string.
 */
final class CalculateCustomersController
{
    public function __invoke(Request $request): JsonResponse
    {
        $teamId = (string) $request->user()?->current_team_id;
        $filters = CustomerListFilters::fromRequest($request, FindCustomField::listForTeam($teamId, CustomFieldTargetEnum::Customer));
        $asked = $request->query('calc');
        $calculations = [];

        foreach (is_array($asked) ? $asked : [] as $columnId => $calculation) {
            $known = is_string($calculation) ? ColumnCalculationEnum::tryFrom($calculation) : null;

            if ($known !== null) {
                $calculations[(string) $columnId] = $known;
            }
        }

        return response()->json([
            'values' => (object) FindCustomer::calculateForTeam(
                $teamId,
                $filters->search,
                $filters->typeId,
                $filters->billingType,
                $filters->status,
                $filters->customFields,
                $calculations,
            ),
        ]);
    }
}
