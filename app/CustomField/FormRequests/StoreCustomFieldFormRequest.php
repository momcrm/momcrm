<?php

declare(strict_types=1);

namespace App\CustomField\FormRequests;

use App\CustomField\Actions\CreateCustomField;
use App\CustomField\Actions\FindCustomField;
use App\CustomField\CustomField;
use App\CustomField\CustomFieldAccess;
use App\CustomField\CustomFieldLinkEnds;
use App\CustomField\CustomFieldRelationEnum;
use App\CustomField\CustomFieldRelationTypeEnum;
use App\CustomField\CustomFieldTargetEnum;
use App\CustomField\CustomFieldTypeEnum;
use App\CustomField\CustomFieldValidationRules;
use App\CustomField\Properties\Description;
use App\CustomField\Properties\Icon;
use App\CustomField\Properties\InverseIcon;
use App\CustomField\Properties\InverseName;
use App\CustomField\Properties\MoreDestinations;
use App\CustomField\Properties\Name;
use App\CustomField\Properties\ObjectId;
use App\CustomField\Properties\Options;
use App\CustomField\Properties\Relation;
use App\CustomField\Properties\RelationObjectId;
use App\CustomField\Properties\Target;
use App\CustomField\Properties\Type;
use App\Shared\Table;
use App\Team\Exceptions\CouldNotViewTeam;
use Closure;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

/**
 * Adds a field to the bottom of one kind of record's custom fields, then
 * goes to the page of the object it was added from.
 *
 * A record link has two ends, and can be added from either. "Belongs to"
 * puts the field on this kind of record, each pointing at one record of the
 * other kind. "Has many" puts it on the other kind, pointing back here, so
 * each record here lists the others that point at it. `name` is always what
 * the end on this kind of record is called and `inverse_name` the other.
 *
 * A "belongs to" link can point at more kinds of record than its first:
 * `more_destinations` lists them, each with what its end is called.
 */
final class StoreCustomFieldFormRequest extends FormRequest
{
    public const string RELATION_TYPE = 'relation_type';

    /**
     * @throws CouldNotViewTeam
     */
    public function authorize(): Response
    {
        return CustomFieldAccess::authorize($this);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $isLink = $this->string(Type::getNameForValidation())->toString() === CustomFieldTypeEnum::Relation->value;
        $linksToObject = $isLink && $this->string(Relation::getNameForValidation())->toString() !== CustomFieldRelationEnum::Member->value;
        $more = MoreDestinations::getNameForValidation();

        return [
            Target::getNameForValidation() => ['required', Rule::enum(CustomFieldTargetEnum::class)],
            Type::getNameForValidation() => ['required', Rule::enum(CustomFieldTypeEnum::class)],
            Name::getNameForValidation() => [
                ...Name::getValidationRulesForCreate($this),
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (is_string($value) && in_array(CustomFieldLinkEnds::normalize($value), CustomFieldLinkEnds::namesOn($this->teamId(), $this->objectKey()), true)) {
                        $fail(__('A field with that name already exists here, or in the archive.'));
                    }
                },
            ],
            Icon::getNameForValidation() => $isLink ? Icon::getValidationRulesForCreate($this) : ['prohibited'],
            ObjectId::getNameForValidation() => $this->string(Target::getNameForValidation())->toString() === CustomFieldTargetEnum::Record->value
                ? ['required', 'uuid', Rule::exists(Table::CustomObjects->value, 'id')->where('team_id', $this->user()?->current_team_id)]
                : ['prohibited'],
            self::RELATION_TYPE => $isLink ? ['sometimes', Rule::enum(CustomFieldRelationTypeEnum::class)] : ['prohibited'],
            Relation::getNameForValidation() => $isLink
                ? ['required', Rule::enum(CustomFieldRelationEnum::class)->except($this->isHasMany() ? [CustomFieldRelationEnum::Member] : [])]
                : ['prohibited'],
            RelationObjectId::getNameForValidation() => $this->string(Relation::getNameForValidation())->toString() === CustomFieldRelationEnum::Record->value
                ? ['required', 'uuid', Rule::exists(Table::CustomObjects->value, 'id')->where('team_id', $this->user()?->current_team_id)->whereNull('archived_at')]
                : ['prohibited'],
            InverseName::getNameForValidation() => $linksToObject
                ? [
                    $this->isHasMany() ? 'required' : 'nullable',
                    'string',
                    'max:50',
                    function (string $attribute, mixed $value, Closure $fail): void {
                        if (! is_string($value)) {
                            return;
                        }

                        $name = CustomFieldLinkEnds::normalize($value);

                        if ($this->linkedKey() === $this->objectKey() && $name === CustomFieldLinkEnds::normalize($this->string(Name::getNameForValidation())->toString())) {
                            $fail(__('Give the two ends of the link different names.'));
                        } elseif (in_array($name, CustomFieldLinkEnds::namesOn($this->teamId(), $this->linkedKey()), true)) {
                            $fail(__('A field with that name already exists there, or in the archive.'));
                        }
                    },
                ]
                : ['prohibited'],
            InverseIcon::getNameForValidation() => $linksToObject ? Icon::getValidationRulesForCreate($this) : ['prohibited'],
            $more => $linksToObject && ! $this->isHasMany()
                ? [
                    'sometimes',
                    'array',
                    'max:10',
                    function (string $attribute, mixed $value, Closure $fail): void {
                        $keys = [$this->linkedKey(), ...array_map($this->destinationKey(...), is_array($value) ? $value : [])];

                        if (count($keys) !== count(array_unique($keys))) {
                            $fail(__('Choose each kind of record once.'));
                        }
                    },
                ]
                : ['prohibited'],
            "{$more}.*.relation" => ['required', Rule::enum(CustomFieldRelationEnum::class)->except([CustomFieldRelationEnum::Member])],
            "{$more}.*.relation_object_id" => [
                'nullable',
                "required_if:{$more}.*.relation,".CustomFieldRelationEnum::Record->value,
                "prohibited_unless:{$more}.*.relation,".CustomFieldRelationEnum::Record->value,
                'uuid',
                Rule::exists(Table::CustomObjects->value, 'id')->where('team_id', $this->user()?->current_team_id)->whereNull('archived_at'),
            ],
            "{$more}.*.inverse_name" => [
                'nullable',
                'string',
                'max:50',
                function (string $attribute, mixed $value, Closure $fail) use ($more): void {
                    if (! is_string($value)) {
                        return;
                    }

                    $key = $this->destinationKey($this->input($more.'.'.(explode('.', $attribute)[1] ?? '')));
                    $name = CustomFieldLinkEnds::normalize($value);

                    if ($key === $this->objectKey() && $name === CustomFieldLinkEnds::normalize($this->string(Name::getNameForValidation())->toString())) {
                        $fail(__('Give the two ends of the link different names.'));
                    } elseif (in_array($name, CustomFieldLinkEnds::namesOn($this->teamId(), $key), true)) {
                        $fail(__('A field with that name already exists there, or in the archive.'));
                    }
                },
            ],
            "{$more}.*.inverse_icon" => Icon::getValidationRulesForCreate($this),
            Description::getNameForValidation() => Description::getValidationRulesForCreate($this),
            ...CustomFieldValidationRules::options(CustomFieldTypeEnum::tryFrom($this->string(Type::getNameForValidation())->toString())),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            Relation::getNameForValidation().'.required' => __('Choose what the field links to.'),
            Relation::getNameForValidation().'.enum' => __('Choose a kind of record the field can link to.'),
            RelationObjectId::getNameForValidation().'.required' => __('Choose the object the field links to.'),
            RelationObjectId::getNameForValidation().'.exists' => __('Choose one of your objects to link to.'),
            RelationObjectId::getNameForValidation().'.prohibited' => __('Only links to a custom object name one.'),
            ObjectId::getNameForValidation().'.required' => __('Choose the object the field is for.'),
            ObjectId::getNameForValidation().'.exists' => __('Choose one of your objects.'),
            ObjectId::getNameForValidation().'.prohibited' => __('Only fields on custom objects name an object.'),
            Relation::getNameForValidation().'.prohibited' => __('Only record links say what they link to.'),
            InverseName::getNameForValidation().'.required' => __('Name the field on the other object.'),
            InverseName::getNameForValidation().'.prohibited' => __('Only links between objects have a field at the other end.'),
            MoreDestinations::getNameForValidation().'.prohibited' => __('Only a "belongs to" link can point at several kinds of record.'),
            MoreDestinations::getNameForValidation().'.*.relation.enum' => __('Choose a kind of record the field can link to.'),
            MoreDestinations::getNameForValidation().'.*.relation_object_id.exists' => __('Choose one of your objects to link to.'),
            ...CustomFieldValidationRules::messages(),
        ];
    }

    public function process(): RedirectResponse
    {
        $teamId = $this->teamId();
        $type = CustomFieldTypeEnum::from($this->string(Type::getNameForValidation())->toString());
        $isLink = $type === CustomFieldTypeEnum::Relation;
        $name = $this->string(Name::getNameForValidation())->trim()->toString();

        $field = CustomField::new()
            ->setTeamId($teamId)
            ->setTarget($this->string(Target::getNameForValidation())->toString())
            ->setObjectId($this->objectId())
            ->setType($type)
            ->setRelation($isLink ? $this->input(Relation::getNameForValidation()) : null)
            ->setRelationObjectId($isLink ? $this->input(RelationObjectId::getNameForValidation()) : null)
            ->setName($name)
            ->setIcon($this->input(Icon::getNameForValidation()))
            ->setInverseName($this->string(InverseName::getNameForValidation())->trim()->toString() ?: null)
            ->setInverseIcon($this->input(InverseIcon::getNameForValidation()))
            ->setMoreDestinations($this->moreDestinations())
            ->setDescription($this->input(Description::getNameForValidation()))
            ->setOptions($type->hasOptions() ? CustomFieldValidationRules::normalizeOptions($this->validated(Options::getNameForValidation())) : []);

        if ($this->isHasMany()) {
            $field = $this->fromTheOtherEnd($field);
        }

        $target = $field->getTarget()->toEnum();
        $lastPosition = FindCustomField::listForTeam($teamId, $target, withArchived: true, objectId: $field->getObjectId()->toNullableString())
            ->map(fn (CustomField $existing): int => $existing->getPosition()->toInteger())
            ->max();

        CreateCustomField::fromCustomField($field->setPosition(is_int($lastPosition) ? $lastPosition + 1 : 0));

        Inertia::flash('toast', ['type' => 'success', 'message' => __(':name added.', ['name' => $name])]);

        return to_route('custom-objects.fields', $this->objectKey());
    }

    /**
     * A "has many" link as it is stored: as a field on the other kind of
     * record that points back at this one, with the two ends' names and
     * icons swapped to match.
     */
    private function fromTheOtherEnd(CustomField $field): CustomField
    {
        $here = $field->getTarget()->toEnum();
        $there = $field->getRelation()->toEnum();

        return $field
            ->setTarget($there->value)
            ->setObjectId($field->getRelationObjectId()->toNullableString())
            ->setRelation($here->value)
            ->setRelationObjectId($this->objectId())
            ->setName($field->getInverseName()->toString())
            ->setIcon($field->getInverseIcon()->toNullableString())
            ->setInverseName($this->string(Name::getNameForValidation())->trim()->toString())
            ->setInverseIcon($this->input(Icon::getNameForValidation()));
    }

    /**
     * The further kinds of record the link can point at, as they are stored.
     *
     * @return list<array{relation: string, relation_object_id: ?string, inverse_name: ?string, inverse_icon: ?string}>
     */
    private function moreDestinations(): array
    {
        $entries = $this->validated(MoreDestinations::getNameForValidation());
        $more = [];

        foreach (is_array($entries) ? $entries : [] as $entry) {
            $relation = is_array($entry) ? ($entry['relation'] ?? null) : null;

            if (is_array($entry) && is_string($relation)) {
                $objectId = $entry['relation_object_id'] ?? null;
                $name = $entry['inverse_name'] ?? null;
                $icon = $entry['inverse_icon'] ?? null;

                $more[] = [
                    'relation' => $relation,
                    'relation_object_id' => $relation === CustomFieldRelationEnum::Record->value && is_string($objectId) ? $objectId : null,
                    'inverse_name' => is_string($name) && trim($name) !== '' ? trim($name) : null,
                    'inverse_icon' => is_string($icon) ? $icon : null,
                ];
            }
        }

        return $more;
    }

    /**
     * The object one of the further destinations points at: a built-in
     * kind or a custom object's id. Empty when it names neither.
     */
    private function destinationKey(mixed $entry): string
    {
        $relation = is_array($entry) ? ($entry['relation'] ?? null) : null;
        $key = is_array($entry) && $relation === CustomFieldRelationEnum::Record->value ? ($entry['relation_object_id'] ?? null) : $relation;

        return is_string($key) ? $key : '';
    }

    private function teamId(): string
    {
        return (string) $this->user()?->current_team_id;
    }

    /**
     * Whether the link is added from the end that lists records, so the
     * field itself goes on the other kind of record.
     */
    private function isHasMany(): bool
    {
        return $this->string(self::RELATION_TYPE)->toString() === CustomFieldRelationTypeEnum::HasMany->value;
    }

    /**
     * The custom object the field is for, when it is for one.
     */
    private function objectId(): ?string
    {
        return $this->string(Target::getNameForValidation())->toString() === CustomFieldTargetEnum::Record->value
            ? $this->string(ObjectId::getNameForValidation())->toString()
            : null;
    }

    /**
     * The object the field is added from: a built-in kind or a custom
     * object's id.
     */
    private function objectKey(): string
    {
        return $this->objectId() ?? $this->string(Target::getNameForValidation())->toString();
    }

    /**
     * The object at the other end of a link, keyed the same way.
     */
    private function linkedKey(): string
    {
        $relation = $this->string(Relation::getNameForValidation())->toString();

        return $relation === CustomFieldRelationEnum::Record->value
            ? $this->string(RelationObjectId::getNameForValidation())->toString()
            : $relation;
    }
}
