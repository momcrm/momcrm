<?php

declare(strict_types=1);

namespace App\CustomField\Controllers;

use App\CustomField\Actions\FindCustomField;
use App\CustomField\CustomFieldRelationEnum;
use App\CustomField\Exceptions\CouldNotFindCustomField;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The team's records a record-link field is on, matching a search: what can
 * be linked to a record from the other end of the link, such as the tickets
 * that could have this vehicle as their "Vehicle". Any member of the team
 * may look them up.
 */
final class ListCustomFieldHoldersController
{
    /**
     * @throws CouldNotFindCustomField
     */
    public function __invoke(Request $request, string $customField): JsonResponse
    {
        $teamId = (string) $request->user()?->current_team_id;
        $field = FindCustomField::byIdForTeam($customField, $teamId);

        if ($field->getRelation()->isNull() || $field->isArchived()) {
            throw CouldNotFindCustomField::notFound();
        }

        return response()->json([
            'records' => CustomFieldRelationEnum::from($field->getTarget()->toEnum()->value)
                ->search($teamId, $request->string('search')->trim()->toString(), objectId: $field->getObjectId()->toNullableString()),
        ]);
    }
}
