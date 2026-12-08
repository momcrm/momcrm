<?php

declare(strict_types=1);

namespace App\Task;

use App\Task\Factories\TaskFactory;
use App\Task\Properties\AssigneeId;
use App\Task\Properties\CompletedAt;
use App\Task\Properties\CreatedAt;
use App\Task\Properties\CreatedById;
use App\Task\Properties\Description;
use App\Task\Properties\DueOn;
use App\Task\Properties\Id;
use App\Task\Properties\Priority;
use App\Task\Properties\Status;
use App\Task\Properties\SubjectId;
use App\Task\Properties\SubjectType;
use App\Task\Properties\TeamId;
use App\Task\Properties\Title;
use App\Task\Properties\UpdatedAt;
use Illuminate\Support\Collection;
use Mom\Data\AbstractData;
use Mom\Data\AbstractValue;

/**
 * Something to be done about a lead or a deal, by a team member, maybe by
 * a day.
 *
 * @extends AbstractData<TaskEloquentModel>
 */
final class Task extends AbstractData
{
    public function __construct(
        public AssigneeId $assigneeId,
        public CompletedAt $completedAt,
        public CreatedAt $createdAt,
        public CreatedById $createdById,
        public Description $description,
        public DueOn $dueOn,
        public Id $id,
        public Priority $priority,
        public Status $status,
        public SubjectId $subjectId,
        public SubjectType $subjectType,
        public TeamId $teamId,
        public Title $title,
        public UpdatedAt $updatedAt,
    ) {}

    public static function getFactory(): TaskFactory
    {
        return TaskEloquentModel::factory();
    }

    public function getPrimaryKey(): AbstractValue
    {
        return $this->getId();
    }

    /**
     * @param  Collection<int, mixed>|array<int, mixed>  $items
     */
    public static function collect(Collection|array $items, string $method = 'fromData'): TaskCollection
    {
        if ($items instanceof TaskCollection) {
            return $items;
        }

        return TaskCollection::make(parent::collect($items, $method)->all());
    }

    /**
     * Whether the task is still to be done.
     */
    public function isOpen(): bool
    {
        return $this->getStatus()->toEnum()->isOpen();
    }

    /**
     * The task as the lead and deal pages list it.
     *
     * @return array{id: string, title: string, description: ?string, status: string, priority: string, due_on: ?string, assignee_id: ?string, completed_at: ?string, created_at: ?string}
     */
    public function toListItem(): array
    {
        return [
            'id' => $this->getId()->toString(),
            'title' => $this->getTitle()->toString(),
            'description' => $this->getDescription()->toNullableString(),
            'status' => $this->getStatus()->toEnum()->value,
            'priority' => $this->getPriority()->toEnum()->value,
            'due_on' => $this->getDueOn()->toNullableCarbon()?->toDateString(),
            'assignee_id' => $this->getAssigneeId()->toNullableString(),
            'completed_at' => $this->getCompletedAt()->toNullableCarbon()?->toIso8601String(),
            'created_at' => $this->getCreatedAt()->toNullableCarbon()?->toIso8601String(),
        ];
    }

    public function getAssigneeId(): AssigneeId
    {
        return $this->assigneeId;
    }

    public function setAssigneeId(mixed $assigneeId): self
    {
        $this->assigneeId = new AssigneeId($assigneeId instanceof AbstractValue ? $assigneeId->toValue() : $assigneeId);

        return $this;
    }

    public function getCompletedAt(): CompletedAt
    {
        return $this->completedAt;
    }

    public function setCompletedAt(mixed $completedAt): self
    {
        $this->completedAt = new CompletedAt($completedAt instanceof AbstractValue ? $completedAt->toValue() : $completedAt);

        return $this;
    }

    public function getCreatedAt(): CreatedAt
    {
        return $this->createdAt;
    }

    public function setCreatedAt(mixed $createdAt): self
    {
        $this->createdAt = new CreatedAt($createdAt instanceof AbstractValue ? $createdAt->toValue() : $createdAt);

        return $this;
    }

    public function getCreatedById(): CreatedById
    {
        return $this->createdById;
    }

    public function setCreatedById(mixed $createdById): self
    {
        $this->createdById = new CreatedById($createdById instanceof AbstractValue ? $createdById->toValue() : $createdById);

        return $this;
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

    public function getDueOn(): DueOn
    {
        return $this->dueOn;
    }

    public function setDueOn(mixed $dueOn): self
    {
        $this->dueOn = new DueOn($dueOn instanceof AbstractValue ? $dueOn->toValue() : $dueOn);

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

    public function getPriority(): Priority
    {
        return $this->priority;
    }

    public function setPriority(mixed $priority): self
    {
        $this->priority = new Priority($priority instanceof AbstractValue ? $priority->toValue() : $priority);

        return $this;
    }

    public function getStatus(): Status
    {
        return $this->status;
    }

    public function setStatus(mixed $status): self
    {
        $this->status = new Status($status instanceof AbstractValue ? $status->toValue() : $status);

        return $this;
    }

    public function getSubjectId(): SubjectId
    {
        return $this->subjectId;
    }

    public function setSubjectId(mixed $subjectId): self
    {
        $this->subjectId = new SubjectId($subjectId instanceof AbstractValue ? $subjectId->toValue() : $subjectId);

        return $this;
    }

    public function getSubjectType(): SubjectType
    {
        return $this->subjectType;
    }

    public function setSubjectType(mixed $subjectType): self
    {
        $this->subjectType = new SubjectType($subjectType instanceof AbstractValue ? $subjectType->toValue() : $subjectType);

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

    public function getTitle(): Title
    {
        return $this->title;
    }

    public function setTitle(mixed $title): self
    {
        $this->title = new Title($title instanceof AbstractValue ? $title->toValue() : $title);

        return $this;
    }

    public function getUpdatedAt(): UpdatedAt
    {
        return $this->updatedAt;
    }

    public function setUpdatedAt(mixed $updatedAt): self
    {
        $this->updatedAt = new UpdatedAt($updatedAt instanceof AbstractValue ? $updatedAt->toValue() : $updatedAt);

        return $this;
    }
}
