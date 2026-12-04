<?php

declare(strict_types=1);

namespace App\CustomField\Controllers;

use App\CustomField\Actions\FindCustomField;
use App\CustomField\CustomFieldRelationEnum;
use App\CustomField\Exceptions\CouldNotFindCustomField;
use App\CustomObject\Actions\FindCustomObject;
use App\CustomObject\CustomObject;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The team's records a record-link field can point at, matching a search,
 * for the field's picker. Any member of the team may look them up. A link
 * that can point at several kinds of record finds some of each, and says
 * which kind each is.
 */
final class ListCustomFieldRecordsController
{
    /** How many records of each kind a link to several kinds offers. */
    private const int PER_KIND = 8;

    /**
     * @throws CouldNotFindCustomField
     */
    public function __invoke(Request $request, string $customField): JsonResponse
    {
        $teamId = (string) $request->user()?->current_team_id;
        $field = FindCustomField::byIdForTeam($customField, $teamId);
        $destinations = $field->destinations();
        $search = $request->string('search')->trim()->toString();

        if ($destinations === []) {
            throw CouldNotFindCustomField::notFound();
        }

        if (count($destinations) === 1) {
            return response()->json(['records' => $destinations[0]->search($teamId, $search)]);
        }

        $objects = FindCustomObject::listForTeam($teamId);
        $records = [];

        foreach ($destinations as $destination) {
            $group = $destination->relation === CustomFieldRelationEnum::Record
                ? $objects->first(fn (CustomObject $object): bool => $object->getId()->equalsTo($destination->objectId))->getNamePlural()->toNullableString()
                : ($destination->relation->standardObject()?->label() ?? __('Team members'));

            // An archived object's records are not offered.
            if ($group === null) {
                continue;
            }

            foreach ($destination->search($teamId, $search, self::PER_KIND) as $record) {
                $records[] = [...$record, 'group' => $group];
            }
        }

        return response()->json(['records' => $records]);
    }
}
