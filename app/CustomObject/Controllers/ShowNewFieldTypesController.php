<?php

declare(strict_types=1);

namespace App\CustomObject\Controllers;

use App\CustomField\CustomFieldAccess;
use App\CustomField\CustomFieldTypeEnum;
use App\CustomObject\Exceptions\CouldNotFindCustomObject;
use App\CustomObject\ObjectPage;
use App\Team\Exceptions\CouldNotViewTeam;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The first step of adding a field to an object, for owners and admins:
 * choosing what kind of field it is. `{object}` is a built-in kind
 * ("ticket") or a custom object's id.
 */
final class ShowNewFieldTypesController
{
    /**
     * @throws CouldNotViewTeam
     * @throws CouldNotFindCustomObject
     */
    public function __invoke(Request $request, string $object): Response
    {
        CustomFieldAccess::authorize($request);

        $page = ObjectPage::find(CustomFieldAccess::team($request)->getId()->toString(), $object);

        return Inertia::render('settings/object-new-field', [
            'object' => $page->header(),
            'types' => array_map(fn (CustomFieldTypeEnum $type): array => [
                'value' => $type->value,
                'label' => $type->label(),
                'has_options' => $type->hasOptions(),
            ], CustomFieldTypeEnum::cases()),
        ]);
    }
}
