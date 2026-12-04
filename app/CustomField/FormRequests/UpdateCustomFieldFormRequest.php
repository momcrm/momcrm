<?php

declare(strict_types=1);

namespace App\CustomField\FormRequests;

use App\CustomField\Actions\FindCustomField;
use App\CustomField\Actions\UpdateCustomField;
use App\CustomField\CustomField;
use App\CustomField\CustomFieldAccess;
use App\CustomField\CustomFieldLinkEnds;
use App\CustomField\CustomFieldTypeEnum;
use App\CustomField\CustomFieldValidationRules;
use App\CustomField\Exceptions\CouldNotFindCustomField;
use App\CustomField\Properties\Description;
use App\CustomField\Properties\Icon;
use App\CustomField\Properties\InverseIcon;
use App\CustomField\Properties\InverseName;
use App\CustomField\Properties\JunctionFieldId;
use App\CustomField\Properties\Name;
use App\CustomField\Properties\Options;
use App\Team\Exceptions\CouldNotViewTeam;
use Closure;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\RedirectResponse;

/**
 * Renames a field, changes its hint, or edits a select's options. A record
 * link can also have either end renamed or given another icon, and its
 * other end made to skip a junction object (see JunctionFieldId). Its record
 * type and its type stay as they are, so stored values keep their meaning.
 */
final class UpdateCustomFieldFormRequest extends FormRequest
{
    public CustomField $field;

    public function __construct()
    {
        parent::__construct();

        $this->field = CustomField::new();
    }

    /**
     * @throws CouldNotViewTeam
     * @throws CouldNotFindCustomField
     */
    public function authorize(): Response
    {
        $this->field = CustomFieldAccess::field($this);

        return CustomFieldAccess::authorize($this);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $id = $this->field->getId()->toString();
        $teamId = $this->field->getTeamId()->toString();
        $isLink = $this->field->getType()->toEnum() === CustomFieldTypeEnum::Relation;
        $linkedKey = $this->field->linkedObjectKey();
        $isSelfLink = $linkedKey === $this->field->objectKey();

        return [
            Name::getNameForValidation() => [
                'sometimes',
                ...Name::getValidationRulesForCreate($this),
                function (string $attribute, mixed $value, Closure $fail) use ($id, $teamId, $isSelfLink): void {
                    // When both ends of a link from an object to itself are renamed, they are compared below.
                    $except = [[$id, CustomFieldLinkEnds::OWN], ...($isSelfLink && $this->has(InverseName::getNameForValidation()) ? [[$id, CustomFieldLinkEnds::OTHER]] : [])];

                    if (is_string($value) && in_array(CustomFieldLinkEnds::normalize($value), CustomFieldLinkEnds::namesOn($teamId, $this->field->objectKey(), $except), true)) {
                        $fail(__('A field with that name already exists here, or in the archive.'));
                    }
                },
            ],
            Icon::getNameForValidation() => $isLink ? ['sometimes', ...Icon::getValidationRulesForCreate($this)] : ['prohibited'],
            InverseName::getNameForValidation() => $linkedKey === null ? ['prohibited'] : [
                'sometimes',
                'nullable',
                'string',
                'max:50',
                function (string $attribute, mixed $value, Closure $fail) use ($id, $teamId, $linkedKey, $isSelfLink): void {
                    if (! is_string($value)) {
                        return;
                    }

                    $name = CustomFieldLinkEnds::normalize($value);
                    $ownName = $this->has(Name::getNameForValidation())
                        ? $this->string(Name::getNameForValidation())->toString()
                        : $this->field->getName()->toString();

                    if ($isSelfLink && $name === CustomFieldLinkEnds::normalize($ownName)) {
                        $fail(__('Give the two ends of the link different names.'));
                    } elseif (in_array($name, CustomFieldLinkEnds::namesOn($teamId, $linkedKey, [[$id, CustomFieldLinkEnds::OWN], [$id, CustomFieldLinkEnds::OTHER]]), true)) {
                        $fail(__('A field with that name already exists there, or in the archive.'));
                    }
                },
            ],
            InverseIcon::getNameForValidation() => $linkedKey === null ? ['prohibited'] : ['sometimes', ...Icon::getValidationRulesForCreate($this)],
            JunctionFieldId::getNameForValidation() => [
                'sometimes',
                'nullable',
                'uuid',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (! in_array($value, FindCustomField::junctionCandidates($this->field)->ids(), true)) {
                        $fail(__('Choose another link on the same object that points at a kind of record.'));
                    }
                },
            ],
            Description::getNameForValidation() => ['sometimes', ...Description::getValidationRulesForCreate($this)],
            ...CustomFieldValidationRules::options($this->field->getType()->toEnum(), isUpdate: true),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            InverseName::getNameForValidation().'.prohibited' => __('Only links between objects have a field at the other end.'),
            ...CustomFieldValidationRules::messages(),
        ];
    }

    public function process(): RedirectResponse
    {
        $validated = $this->validated();

        if (array_key_exists(Name::getNameForValidation(), $validated)) {
            $this->field->setName($this->string(Name::getNameForValidation())->trim()->toString());
        }

        if (array_key_exists(Icon::getNameForValidation(), $validated)) {
            $this->field->setIcon($validated[Icon::getNameForValidation()]);
        }

        if (array_key_exists(InverseName::getNameForValidation(), $validated)) {
            $this->field->setInverseName($this->string(InverseName::getNameForValidation())->trim()->toString() ?: null);
        }

        if (array_key_exists(InverseIcon::getNameForValidation(), $validated)) {
            $this->field->setInverseIcon($validated[InverseIcon::getNameForValidation()]);
        }

        if (array_key_exists(JunctionFieldId::getNameForValidation(), $validated)) {
            $this->field->setJunctionFieldId($validated[JunctionFieldId::getNameForValidation()]);
        }

        if (array_key_exists(Description::getNameForValidation(), $validated)) {
            $this->field->setDescription($validated[Description::getNameForValidation()]);
        }

        if (array_key_exists(Options::getNameForValidation(), $validated)) {
            $this->field->setOptions(CustomFieldValidationRules::normalizeOptions(
                $validated[Options::getNameForValidation()],
                $this->field->getOptions()->toOptions(),
            ));
        }

        UpdateCustomField::fromCustomField($this->field);

        return back();
    }
}
