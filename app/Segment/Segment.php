<?php

declare(strict_types=1);

namespace App\Segment;

use App\Segment\Factories\SegmentFactory;
use App\Segment\Properties\CreatedAt;
use App\Segment\Properties\CreatedBy;
use App\Segment\Properties\Filters;
use App\Segment\Properties\Id;
use App\Segment\Properties\Name;
use App\Segment\Properties\Target;
use App\Segment\Properties\TeamId;
use App\Segment\Properties\UpdatedAt;
use Illuminate\Support\Collection;
use Mom\Data\AbstractData;
use Mom\Data\AbstractValue;

/**
 * A saved audience: the filters of the leads list or of the contacts list
 * under a name. Who is in it is worked out each time, so a lead that starts
 * to match joins it and one that stops matching leaves.
 *
 * @extends AbstractData<SegmentEloquentModel>
 */
final class Segment extends AbstractData
{
    public function __construct(
        public CreatedAt $createdAt,
        public CreatedBy $createdBy,
        public Filters $filters,
        public Id $id,
        public Name $name,
        public Target $target,
        public TeamId $teamId,
        public UpdatedAt $updatedAt,
    ) {}

    public static function getFactory(): SegmentFactory
    {
        return SegmentEloquentModel::factory();
    }

    public function getPrimaryKey(): AbstractValue
    {
        return $this->getId();
    }

    /**
     * @param  Collection<int, mixed>|array<int, mixed>  $items
     */
    public static function collect(Collection|array $items, string $method = 'fromData'): SegmentCollection
    {
        if ($items instanceof SegmentCollection) {
            return $items;
        }

        return SegmentCollection::make(parent::collect($items, $method)->all());
    }

    public function getCreatedAt(): CreatedAt
    {
        return $this->createdAt;
    }

    public function getCreatedBy(): CreatedBy
    {
        return $this->createdBy;
    }

    public function setCreatedBy(mixed $createdBy): self
    {
        $this->createdBy = new CreatedBy($createdBy instanceof AbstractValue ? $createdBy->toValue() : $createdBy);

        return $this;
    }

    public function getFilters(): Filters
    {
        return $this->filters;
    }

    public function setFilters(mixed $filters): self
    {
        $this->filters = new Filters($filters instanceof AbstractValue ? $filters->toValue() : $filters);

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

    public function getUpdatedAt(): UpdatedAt
    {
        return $this->updatedAt;
    }
}
