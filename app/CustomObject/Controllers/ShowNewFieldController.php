<?php

declare(strict_types=1);

namespace App\CustomObject\Controllers;

use App\CustomField\CustomFieldAccess;
use App\CustomField\CustomFieldRelationEnum;
use App\CustomField\CustomFieldRelationTypeEnum;
use App\CustomField\CustomFieldTypeEnum;
use App\CustomObject\Exceptions\CouldNotFindCustomObject;
use App\CustomObject\ObjectPage;
use App\Team\Exceptions\CouldNotViewTeam;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The second step of adding a field to an object, for owners and admins:
 * naming it and setting it up, with a preview. `?type=` is the kind of field
 * chosen in the first step, which is where an unknown one is sent back to.
 *
 * A record link is set up with the objects it can lead to, each with the
 * name of one of its records for the preview.
 */
final class ShowNewFieldController
{
    /**
     * @throws CouldNotViewTeam
     * @throws CouldNotFindCustomObject
     */
    public function __invoke(Request $request, string $object): Response|RedirectResponse
    {
        CustomFieldAccess::authorize($request);

        $teamId = CustomFieldAccess::team($request)->getId()->toString();
        $page = ObjectPage::find($teamId, $object);
        $type = CustomFieldTypeEnum::tryFrom($request->string('type')->toString());

        if ($type === null) {
            return to_route('custom-objects.new-field', $page->key());
        }

        $isLink = $type === CustomFieldTypeEnum::Relation;

        return Inertia::render('settings/object-configure-field', [
            'object' => $page->header(),
            'current' => $page->target()->value,
            'currentObject' => $page->objectId(),
            'type' => ['value' => $type->value, 'label' => $type->label(), 'has_options' => $type->hasOptions()],
            'catalog' => $isLink ? $page->catalogWithSamples($teamId) : [],
            'memberSample' => $isLink ? ObjectPage::sample(CustomFieldRelationEnum::Member, $teamId) : null,
            'relationTypes' => CustomFieldRelationTypeEnum::options(),
        ]);
    }
}
