<?php

declare(strict_types=1);

namespace App\SlaPolicy;

use App\SlaPolicy\Factories\SlaPolicyFactory;
use App\SlaPolicy\Properties\CreatedAt;
use App\SlaPolicy\Properties\Id;
use App\SlaPolicy\Properties\IsDefault;
use App\SlaPolicy\Properties\Name;
use App\SlaPolicy\Properties\Targets;
use App\SlaPolicy\Properties\TeamId;
use App\SlaPolicy\Properties\Timezone;
use App\SlaPolicy\Properties\UpdatedAt;
use App\SlaPolicy\Properties\WorkScheduleId;
use Illuminate\Support\Collection;
use Mom\Data\AbstractData;
use Mom\Data\AbstractValue;

/**
 * How soon a team promises to answer and resolve its companies' tickets, by
 * priority, counted in the hours of one of its work schedules or around the
 * clock. A company follows its own policy, or else the team's default.
 *
 * @extends AbstractData<SlaPolicyEloquentModel>
 */
final class SlaPolicy extends AbstractData
{
    public function __construct(
        public CreatedAt $createdAt,
        public Id $id,
        public IsDefault $isDefault,
        public Name $name,
        public Targets $targets,
        public TeamId $teamId,
        public Timezone $timezone,
        public UpdatedAt $updatedAt,
        public WorkScheduleId $workScheduleId,
    ) {}

    public static function getFactory(): SlaPolicyFactory
    {
        return SlaPolicyEloquentModel::factory();
    }

    public function getPrimaryKey(): AbstractValue
    {
        return $this->getId();
    }

    /**
     * @param  Collection<int, mixed>|array<int, mixed>  $items
     */
    public static function collect(Collection|array $items, string $method = 'fromData'): SlaPolicyCollection
    {
        if ($items instanceof SlaPolicyCollection) {
            return $items;
        }

        return SlaPolicyCollection::make(parent::collect($items, $method)->all());
    }

    /**
     * @param  list<string>  $customerIds  the companies held to it
     * @return array{id: string, name: string, is_default: bool, work_schedule_id: ?string, timezone: string, targets: array<string, array{response: ?int, resolution: ?int}>, customer_ids: list<string>}
     */
    public function toSummary(array $customerIds = []): array
    {
        $targets = [];

        foreach ($this->getTargets()->toCollection()->keys() as $priorityId) {
            $targets[(string) $priorityId] = $this->getTargets()->forPriority((string) $priorityId);
        }

        return [
            'id' => $this->getId()->toString(),
            'name' => $this->getName()->toString(),
            'is_default' => $this->getIsDefault()->toBoolean(),
            'work_schedule_id' => $this->getWorkScheduleId()->toNullableString(),
            'timezone' => $this->getTimezone()->toString(),
            'targets' => $targets,
            'customer_ids' => $customerIds,
        ];
    }

    public function getCreatedAt(): CreatedAt
    {
        return $this->createdAt;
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

    public function getIsDefault(): IsDefault
    {
        return $this->isDefault;
    }

    public function setIsDefault(mixed $isDefault): self
    {
        $this->isDefault = new IsDefault($isDefault instanceof AbstractValue ? $isDefault->toValue() : $isDefault);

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

    public function getTargets(): Targets
    {
        return $this->targets;
    }

    public function setTargets(mixed $targets): self
    {
        $this->targets = new Targets($targets instanceof AbstractValue ? $targets->toValue() : $targets);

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

    public function getTimezone(): Timezone
    {
        return $this->timezone;
    }

    public function setTimezone(mixed $timezone): self
    {
        $this->timezone = new Timezone($timezone instanceof AbstractValue ? $timezone->toValue() : $timezone);

        return $this;
    }

    public function getUpdatedAt(): UpdatedAt
    {
        return $this->updatedAt;
    }

    public function getWorkScheduleId(): WorkScheduleId
    {
        return $this->workScheduleId;
    }

    public function setWorkScheduleId(mixed $workScheduleId): self
    {
        $this->workScheduleId = new WorkScheduleId($workScheduleId instanceof AbstractValue ? $workScheduleId->toValue() : $workScheduleId);

        return $this;
    }
}
