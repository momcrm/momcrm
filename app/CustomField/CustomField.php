<?php

declare(strict_types=1);

namespace App\CustomField;

use App\CustomField\Factories\CustomFieldFactory;
use App\CustomField\Properties\ArchivedAt;
use App\CustomField\Properties\CreatedAt;
use App\CustomField\Properties\Description;
use App\CustomField\Properties\Icon;
use App\CustomField\Properties\Id;
use App\CustomField\Properties\InverseIcon;
use App\CustomField\Properties\InverseName;
use App\CustomField\Properties\JunctionFieldId;
use App\CustomField\Properties\MoreDestinations;
use App\CustomField\Properties\Name;
use App\CustomField\Properties\ObjectId;
use App\CustomField\Properties\Options;
use App\CustomField\Properties\Position;
use App\CustomField\Properties\Relation;
use App\CustomField\Properties\RelationObjectId;
use App\CustomField\Properties\Target;
use App\CustomField\Properties\TeamId;
use App\CustomField\Properties\Type;
use App\CustomField\Properties\UpdatedAt;
use Illuminate\Support\Collection;
use Mom\Data\AbstractData;
use Mom\Data\AbstractValue;

/**
 * A field a team has added to one kind of record, such as a "Serial number"
 * text field on tickets. The values live on the records themselves.
 *
 * @extends AbstractData<CustomFieldEloquentModel>
 */
final class CustomField extends AbstractData
{
    public function __construct(
        public ArchivedAt $archivedAt,
        public CreatedAt $createdAt,
        public Description $description,
        public Icon $icon,
        public Id $id,
        public InverseIcon $inverseIcon,
        public InverseName $inverseName,
        public JunctionFieldId $junctionFieldId,
        public MoreDestinations $moreDestinations,
        public Name $name,
        public ObjectId $objectId,
        public Options $options,
        public Position $position,
        public Relation $relation,
        public RelationObjectId $relationObjectId,
        public Target $target,
        public TeamId $teamId,
        public Type $type,
        public UpdatedAt $updatedAt,
    ) {}

    public static function getFactory(): CustomFieldFactory
    {
        return CustomFieldEloquentModel::factory();
    }

    public function getPrimaryKey(): AbstractValue
    {
        return $this->getId();
    }

    /**
     * @param  Collection<int, mixed>|array<int, mixed>  $items
     */
    public static function collect(Collection|array $items, string $method = 'fromData'): CustomFieldCollection
    {
        if ($items instanceof CustomFieldCollection) {
            return $items;
        }

        return CustomFieldCollection::make(parent::collect($items, $method)->all());
    }

    /**
     * The fields the frontend needs to show the field and its input.
     *
     * @return array{id: string, target: string, object_id: ?string, type: string, relation: ?string, relation_object_id: ?string, inverse_name: ?string, inverse_icon: ?string, junction_field_id: ?string, destinations: list<array{key: ?string, relation: string, relation_object_id: ?string, inverse_name: ?string, inverse_icon: ?string}>, name: string, icon: ?string, description: ?string, options: list<array{id: string, name: string, hue: ?int}>, position: int, is_archived: bool}
     */
    public function toSummary(): array
    {
        return [
            'id' => $this->getId()->toString(),
            'target' => $this->getTarget()->toEnum()->value,
            'object_id' => $this->getObjectId()->toNullableString(),
            'type' => $this->getType()->toEnum()->value,
            'relation' => $this->getRelation()->toNullableEnum()?->value,
            'relation_object_id' => $this->getRelationObjectId()->toNullableString(),
            'inverse_name' => $this->getInverseName()->toNullableString(),
            'inverse_icon' => $this->getInverseIcon()->toNullableString(),
            'junction_field_id' => $this->getJunctionFieldId()->toNullableString(),
            'destinations' => array_map(fn (CustomFieldDestination $destination): array => $destination->toArray(), $this->destinations()),
            'name' => $this->getName()->toString(),
            'icon' => $this->getIcon()->toNullableString(),
            'description' => $this->getDescription()->toNullableString(),
            'options' => $this->getOptions()->toOptions(),
            'position' => $this->getPosition()->toInteger(),
            'is_archived' => $this->isArchived(),
        ];
    }

    public function isArchived(): bool
    {
        return $this->archivedAt->isNotNull();
    }

    /**
     * The object a record link points at, as objects are keyed: a built-in
     * kind ("customer") or a custom object's id. Null for any other field,
     * and for a link to a team member, who is not a record of an object.
     */
    public function linkedObjectKey(): ?string
    {
        $relation = $this->getRelation()->toNullableEnum();

        return $relation === CustomFieldRelationEnum::Record
            ? $this->getRelationObjectId()->toNullableString()
            : $relation?->standardObject()?->value;
    }

    /**
     * Every kind of record a record link can point at, each with the link's
     * end on it: the first is what Relation says, then any more. Empty for
     * any other field.
     *
     * @return list<CustomFieldDestination>
     */
    public function destinations(): array
    {
        $relation = $this->getRelation()->toNullableEnum();

        return $relation === null ? [] : [
            new CustomFieldDestination(
                $relation,
                $this->getRelationObjectId()->toNullableString(),
                $this->getInverseName()->toNullableString(),
                $this->getInverseIcon()->toNullableString(),
            ),
            ...$this->getMoreDestinations()->toDestinations(),
        ];
    }

    /**
     * The link's end on an object, when it can point at that object's
     * records.
     *
     * @param  string  $objectKey  A built-in kind ("ticket") or a custom object's id.
     */
    public function destinationFor(string $objectKey): ?CustomFieldDestination
    {
        return array_find($this->destinations(), fn (CustomFieldDestination $destination): bool => $destination->key() === $objectKey);
    }

    /**
     * The link's end on a kind of record, when it can point at that kind.
     *
     * @param  ?string  $objectId  The custom object, when the kind is a custom object's record.
     */
    public function destinationMatching(CustomFieldRelationEnum $relation, ?string $objectId): ?CustomFieldDestination
    {
        return array_find($this->destinations(), fn (CustomFieldDestination $destination): bool => $destination->is($relation, $objectId));
    }

    /**
     * The link's end on the kind of record that one record is. A link that
     * can only point at one kind answers with it unasked; with several, it
     * is the kind that has the record, among what the person may see.
     */
    public function destinationOf(string $teamId, string $id): ?CustomFieldDestination
    {
        $destinations = $this->destinations();

        return count($destinations) < 2
            ? ($destinations[0] ?? null)
            : array_find($destinations, fn (CustomFieldDestination $destination): bool => $destination->names($teamId, [$id]) !== []);
    }

    /**
     * The names of the records with these ids that the link can point at,
     * of whichever kind each is, by id.
     *
     * @param  list<string>  $ids
     * @return array<string, string>
     */
    public function linkedNames(string $teamId, array $ids): array
    {
        $names = [];

        foreach ($this->destinations() as $destination) {
            $names += $destination->names($teamId, $ids);
        }

        return $names;
    }

    /**
     * The object the field is on, keyed the same way.
     */
    public function objectKey(): string
    {
        return $this->getObjectId()->toNullableString() ?? $this->getTarget()->toEnum()->value;
    }

    public function getArchivedAt(): ArchivedAt
    {
        return $this->archivedAt;
    }

    public function setArchivedAt(mixed $archivedAt): self
    {
        $this->archivedAt = new ArchivedAt($archivedAt instanceof AbstractValue ? $archivedAt->toValue() : $archivedAt);

        return $this;
    }

    public function getCreatedAt(): CreatedAt
    {
        return $this->createdAt;
    }

    public function getDescription(): Description
    {
        return $this->description;
    }

    public function setDescription(mixed $description): self
    {
        $this->description = new Description($description instanceof AbstractValue ? $description->toValue() : $description);

        return $this;
    }

    public function getIcon(): Icon
    {
        return $this->icon;
    }

    public function setIcon(mixed $icon): self
    {
        $this->icon = new Icon($icon instanceof AbstractValue ? $icon->toValue() : $icon);

        return $this;
    }

    public function getInverseIcon(): InverseIcon
    {
        return $this->inverseIcon;
    }

    public function setInverseIcon(mixed $inverseIcon): self
    {
        $this->inverseIcon = new InverseIcon($inverseIcon instanceof AbstractValue ? $inverseIcon->toValue() : $inverseIcon);

        return $this;
    }

    public function getInverseName(): InverseName
    {
        return $this->inverseName;
    }

    public function setInverseName(mixed $inverseName): self
    {
        $this->inverseName = new InverseName($inverseName instanceof AbstractValue ? $inverseName->toValue() : $inverseName);

        return $this;
    }

    public function getJunctionFieldId(): JunctionFieldId
    {
        return $this->junctionFieldId;
    }

    public function setJunctionFieldId(mixed $junctionFieldId): self
    {
        $this->junctionFieldId = new JunctionFieldId($junctionFieldId instanceof AbstractValue ? $junctionFieldId->toValue() : $junctionFieldId);

        return $this;
    }

    public function getMoreDestinations(): MoreDestinations
    {
        return $this->moreDestinations;
    }

    public function setMoreDestinations(mixed $moreDestinations): self
    {
        $this->moreDestinations = new MoreDestinations($moreDestinations);

        return $this;
    }

    public function getId(): Id
    {
        return $this->id;
    }

    public function setId(mixed $id): self
    {
        $this->id = new Id($id instanceof AbstractValue ? $id->toValue() : $id);

        return $this;
    }

    public function getName(): Name
    {
        return $this->name;
    }

    public function setName(mixed $name): self
    {
        $this->name = new Name($name instanceof AbstractValue ? $name->toValue() : $name);

        return $this;
    }

    public function getObjectId(): ObjectId
    {
        return $this->objectId;
    }

    public function setObjectId(mixed $objectId): self
    {
        $this->objectId = new ObjectId($objectId instanceof AbstractValue ? $objectId->toValue() : $objectId);

        return $this;
    }

    public function getOptions(): Options
    {
        return $this->options;
    }

    public function setOptions(mixed $options): self
    {
        $this->options = new Options($options instanceof AbstractValue ? $options->toValue() : $options);

        return $this;
    }

    public function getPosition(): Position
    {
        return $this->position;
    }

    public function setPosition(mixed $position): self
    {
        $this->position = new Position($position instanceof AbstractValue ? $position->toValue() : $position);

        return $this;
    }

    public function getRelation(): Relation
    {
        return $this->relation;
    }

    public function setRelation(mixed $relation): self
    {
        $this->relation = new Relation($relation instanceof AbstractValue ? $relation->toValue() : $relation);

        return $this;
    }

    public function getRelationObjectId(): RelationObjectId
    {
        return $this->relationObjectId;
    }

    public function setRelationObjectId(mixed $relationObjectId): self
    {
        $this->relationObjectId = new RelationObjectId($relationObjectId instanceof AbstractValue ? $relationObjectId->toValue() : $relationObjectId);

        return $this;
    }

    public function getTarget(): Target
    {
        return $this->target;
    }

    public function setTarget(mixed $target): self
    {
        $this->target = new Target($target instanceof AbstractValue ? $target->toValue() : $target);

        return $this;
    }

    public function getTeamId(): TeamId
    {
        return $this->teamId;
    }

    public function setTeamId(mixed $teamId): self
    {
        $this->teamId = new TeamId($teamId instanceof AbstractValue ? $teamId->toValue() : $teamId);

        return $this;
    }

    public function getType(): Type
    {
        return $this->type;
    }

    public function setType(mixed $type): self
    {
        $this->type = new Type($type instanceof AbstractValue ? $type->toValue() : $type);

        return $this;
    }

    public function getUpdatedAt(): UpdatedAt
    {
        return $this->updatedAt;
    }
}
