<?php

declare(strict_types=1);

namespace App\CustomObject\Controllers;

use App\CustomField\Actions\FindCustomField;
use App\CustomField\CustomFieldAccess;
use App\CustomField\CustomFieldRelationEnum;
use App\CustomField\CustomFieldTargetEnum;
use App\CustomField\CustomFieldTypeEnum;
use App\CustomObject\Actions\FindCustomObject;
use App\CustomObject\CustomObject;
use App\CustomObject\Exceptions\CouldNotFindCustomObject;
use App\CustomObject\StandardObjectEnum;
use App\Team\Exceptions\CouldNotViewTeam;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * One object's page, for owners and admins: what it is called, a built-in
 * object's own fields (read-only), the custom fields the team has added, and
 * the fields on other objects that link to it. `{object}` is a built-in kind
 * ("ticket") or a custom object's id.
 */
final class ShowObjectFieldsController
{
    /**
     * @throws CouldNotViewTeam
     * @throws CouldNotFindCustomObject
     */
    public function __invoke(Request $request, string $object): Response
    {
        CustomFieldAccess::authorize($request);
        $teamId = CustomFieldAccess::team($request)->getId()->toString();

        $objects = FindCustomObject::listForTeam($teamId);
        $standard = StandardObjectEnum::tryFrom($object);
        $custom = $objects->first(fn (CustomObject $custom): bool => $custom->getId()->equalsTo($object));

        if ($standard === null && $custom->isNull()) {
            throw CouldNotFindCustomObject::notFound();
        }

        $target = $standard === null ? CustomFieldTargetEnum::Record : CustomFieldTargetEnum::from($standard->value);
        $key = $standard === null ? $custom->getId()->toString() : $standard->value;

        $catalog = [
            ...array_map(fn (StandardObjectEnum $other): array => ['key' => $other->value, 'label' => $other->label(), 'icon' => $other->icon(), 'hue' => null], StandardObjectEnum::cases()),
            ...array_values($objects->map(fn (CustomObject $other): array => [
                'key' => $other->getId()->toString(),
                'label' => $other->getNamePlural()->toString(),
                'icon' => $other->getIcon()->toNullableString(),
                'hue' => $other->getHue()->toNullableInteger(),
            ])->all()),
        ];

        $builtInLinks = array_column($standard?->links() ?? [], 'links_to', 'name');

        return Inertia::render('settings/object-fields', [
            'object' => $standard === null
                ? [
                    'key' => $key,
                    'name' => $custom->getName()->toString(),
                    'label' => $custom->getNamePlural()->toString(),
                    'description' => $custom->getDescription()->toNullableString(),
                    'icon' => $custom->getIcon()->toNullableString(),
                    'hue' => $custom->getHue()->toNullableInteger(),
                    'is_standard' => false,
                    'records_url' => route('records.index', $key),
                ]
                : [
                    'key' => $key,
                    'name' => ucfirst($standard->labelSingular()),
                    'label' => $standard->label(),
                    'description' => null,
                    'icon' => $standard->icon(),
                    'hue' => null,
                    'is_standard' => true,
                    'records_url' => $standard->recordsUrl(),
                ],
            'current' => $target->value,
            'currentObject' => $custom->getId()->toNullableString(),
            'builtInFields' => array_map(
                fn (array $field): array => [...$field, 'links_to' => $builtInLinks[$field['name']] ?? null],
                $standard?->fields() ?? [['name' => 'Name', 'type' => 'Text']],
            ),
            'catalog' => $catalog,
            'incomingLinks' => $this->incomingLinks($teamId, $key, array_column($catalog, 'key')),
            'objects' => array_values($objects->map(fn (CustomObject $custom): array => ['value' => $custom->getId()->toString(), 'label' => $custom->getNamePlural()->toString()])->all()),
            'types' => array_map(fn (CustomFieldTypeEnum $type): array => [
                'value' => $type->value,
                'label' => $type->label(),
                'has_options' => $type->hasOptions(),
            ], CustomFieldTypeEnum::cases()),
            'relations' => CustomFieldRelationEnum::options(),
            'fields' => FindCustomField::listForTeam($teamId, $target, withArchived: true, objectId: $custom->getId()->toNullableString())->toSummaries(),
        ]);
    }

    /**
     * The fields on other objects that link to this one: which object each
     * is on, what it is called, and whether the app or the team defined it.
     * Fields on an archived object are left out.
     *
     * @param  list<string>  $liveKeys  Every built-in kind and live custom object's id.
     * @return list<array{object: string, field: string, is_standard: bool}>
     */
    private function incomingLinks(string $teamId, string $key, array $liveKeys): array
    {
        $incoming = [];

        foreach (StandardObjectEnum::cases() as $other) {
            foreach ($other->links() as $link) {
                if ($link['links_to'] === $key) {
                    $incoming[] = ['object' => $other->value, 'field' => $link['name'], 'is_standard' => true];
                }
            }
        }

        foreach (FindCustomField::namesForTeam($teamId) as $owner => $fields) {
            foreach ($fields as $field) {
                if ($field['links_to'] === $key && in_array((string) $owner, $liveKeys, true)) {
                    $incoming[] = ['object' => (string) $owner, 'field' => $field['name'], 'is_standard' => false];
                }
            }
        }

        return $incoming;
    }
}
