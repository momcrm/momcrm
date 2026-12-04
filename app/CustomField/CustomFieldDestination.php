<?php

declare(strict_types=1);

namespace App\CustomField;

/**
 * One kind of record a record link can point at, and the link's end on
 * that kind: what the field there is called and its icon, when someone has
 * given it either. Most links have one; a link that can point at a company
 * or a contact has two.
 */
final readonly class CustomFieldDestination
{
    public function __construct(
        public CustomFieldRelationEnum $relation,
        /** The custom object, when the link points at one's records. */
        public ?string $objectId = null,
        public ?string $inverseName = null,
        public ?string $inverseIcon = null,
    ) {}

    /**
     * The object pointed at, as objects are keyed: a built-in kind
     * ("customer") or a custom object's id. Null for a team member, who is
     * not a record of an object.
     */
    public function key(): ?string
    {
        return $this->relation === CustomFieldRelationEnum::Record
            ? $this->objectId
            : $this->relation->standardObject()?->value;
    }

    /**
     * Whether this is the destination for a kind of record.
     *
     * @param  ?string  $objectId  The custom object, when the kind is a custom object's record.
     */
    public function is(CustomFieldRelationEnum $relation, ?string $objectId): bool
    {
        return $this->relation === $relation
            && ($relation !== CustomFieldRelationEnum::Record || $this->objectId === $objectId);
    }

    /**
     * The names of the team's records of this kind with these ids, by id.
     *
     * @param  list<string>  $ids
     * @return array<string, string>
     */
    public function names(string $teamId, array $ids): array
    {
        return $this->relation->names($teamId, $ids, $this->objectId);
    }

    /**
     * The team's records of this kind matching a search.
     *
     * @return list<array{value: string, label: string}>
     */
    public function search(string $teamId, string $search, int $limit = 20): array
    {
        return $this->relation->search($teamId, $search, $limit, $this->objectId);
    }

    public function named(?string $inverseName, ?string $inverseIcon): self
    {
        return new self($this->relation, $this->objectId, $inverseName, $inverseIcon);
    }

    /**
     * @return array{key: ?string, relation: string, relation_object_id: ?string, inverse_name: ?string, inverse_icon: ?string}
     */
    public function toArray(): array
    {
        return ['key' => $this->key(), ...$this->toStored()];
    }

    /**
     * @return array{relation: string, relation_object_id: ?string, inverse_name: ?string, inverse_icon: ?string}
     */
    public function toStored(): array
    {
        return [
            'relation' => $this->relation->value,
            'relation_object_id' => $this->objectId,
            'inverse_name' => $this->inverseName,
            'inverse_icon' => $this->inverseIcon,
        ];
    }
}
