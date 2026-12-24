<?php

declare(strict_types=1);

namespace App\Contact\Controllers;

use App\Contact\Actions\FindContact;
use App\Contact\ContactListFilters;
use App\CustomField\Actions\FindCustomField;
use App\CustomField\CustomFieldTargetEnum;
use App\Shared\Calculations\ColumnCalculationEnum;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The figures the contacts list's footer shows under its columns, over
 * every contact its search and filters match: `calc[<column id>]=<figure>`
 * alongside the list's own query string. `customer=<id>` narrows it to one
 * company's contacts, for its Contacts tab.
 */
final class CalculateContactsController
{
    public function __invoke(Request $request): JsonResponse
    {
        $teamId = (string) $request->user()?->current_team_id;
        $filters = ContactListFilters::fromRequest($request, FindCustomField::listForTeam($teamId, CustomFieldTargetEnum::Contact));
        $asked = $request->query('calc');
        $calculations = [];

        foreach (is_array($asked) ? $asked : [] as $columnId => $calculation) {
            $known = is_string($calculation) ? ColumnCalculationEnum::tryFrom($calculation) : null;

            if ($known !== null) {
                $calculations[(string) $columnId] = $known;
            }
        }

        return response()->json([
            'values' => (object) FindContact::calculateForTeam(
                $teamId,
                $filters->search,
                $filters->roleId,
                $filters->isPrimary,
                $filters->hasPortalAccess,
                $filters->customFields,
                $calculations,
                $filters->customerId,
                $filters->marketing,
                $filters->score,
            ),
        ]);
    }
}
