<?php

declare(strict_types=1);

namespace App\CustomObject\Controllers;

use App\CustomField\Actions\FindCustomField;
use App\CustomObject\Actions\FindCustomObject;
use App\CustomObject\CustomObjectAccess;
use App\CustomObject\StandardObjectEnum;
use App\Record\Actions\FindRecord;
use App\Team\Exceptions\CouldNotViewTeam;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The team's objects as a diagram, for owners and admins: each built-in and
 * custom object with its fields, how many records it has, and which of its
 * fields link to another object. Archived objects, and links to them, are
 * left out.
 */
final class ShowObjectsOverviewController
{
    /**
     * @throws CouldNotViewTeam
     */
    public function __invoke(Request $request): Response
    {
        CustomObjectAccess::authorize($request);

        $teamId = CustomObjectAccess::team($request)->getId()->toString();
        $userId = (string) $request->user()?->id;
        $customFields = FindCustomField::namesForTeam($teamId);
        $recordCounts = FindRecord::countsForTeam($teamId);

        $objects = array_map(function (StandardObjectEnum $object) use ($teamId, $userId, $customFields): array {
            $links = array_column($object->links(), 'links_to', 'name');

            return [
                'key' => $object->value,
                'label' => $object->label(),
                'icon' => $object->icon(),
                'hue' => null,
                'is_standard' => true,
                'records_count' => $object->visibleQuery($teamId, $userId)->count(),
                'fields' => [
                    ...array_map(fn (array $field): array => ['name' => $field['name'], 'links_to' => $links[$field['name']] ?? null], $object->fields()),
                    ...$customFields[$object->value] ?? [],
                ],
            ];
        }, StandardObjectEnum::cases());

        foreach (FindCustomObject::listForTeam($teamId) as $object) {
            $id = $object->getId()->toString();

            $objects[] = [
                'key' => $id,
                'label' => $object->getNamePlural()->toString(),
                'icon' => $object->getIcon()->toNullableString(),
                'hue' => $object->getHue()->toNullableInteger(),
                'is_standard' => false,
                'records_count' => $recordCounts[$id] ?? 0,
                'fields' => [['name' => 'Name', 'links_to' => null], ...$customFields[$id] ?? []],
            ];
        }

        $keys = array_column($objects, 'key');

        return Inertia::render('settings/objects-overview', [
            'objects' => array_map(fn (array $object): array => [
                ...$object,
                'fields' => array_map(fn (array $field): array => [
                    'name' => $field['name'],
                    'links_to' => in_array($field['links_to'], $keys, true) ? $field['links_to'] : null,
                ], $object['fields']),
            ], $objects),
        ]);
    }
}
