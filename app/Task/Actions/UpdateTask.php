<?php

declare(strict_types=1);

namespace App\Task\Actions;

use App\Task\Notifications\TaskAssignedNotification;
use App\Task\Task;
use App\Task\TaskEloquentModel;
use App\Task\TaskStatusEnum;
use App\Team\Scopes\CurrentTeamScope;
use App\User\UserEloquentModel;

/**
 * Saves a change to a task. Moving it to done marks when; moving it out of
 * done clears that. Someone newly given the task is told, unless they gave
 * it to themselves.
 */
final readonly class UpdateTask
{
    public function __construct(
        private Task $task,
        private ?string $updatedById = null,
    ) {}

    public function __invoke(): Task
    {
        $model = TaskEloquentModel::query()
            ->withoutGlobalScope(CurrentTeamScope::class)
            ->find($this->task->getId()->toString());

        if ($model === null) {
            return $this->task;
        }

        $before = Task::fromEloquentModel($model);
        $isDone = $this->task->getStatus()->toEnum() === TaskStatusEnum::Done;

        if (! $isDone) {
            $this->task->setCompletedAt(null);
        } elseif ($before->getStatus()->toEnum() !== TaskStatusEnum::Done) {
            $this->task->setCompletedAt(now());
        }

        $model->update($this->task->forDatabaseUpdate());

        $assigneeId = $this->task->getAssigneeId()->toNullableString();

        if ($assigneeId !== null && $assigneeId !== $before->getAssigneeId()->toNullableString() && $assigneeId !== $this->updatedById) {
            UserEloquentModel::query()->find($assigneeId)?->notify(new TaskAssignedNotification(
                $model->refresh(),
                $this->updatedById === null ? null : UserEloquentModel::query()->find($this->updatedById),
            ));
        }

        return Task::fromEloquentModel($model->refresh());
    }

    public static function fromTask(Task $task, ?string $updatedById = null): Task
    {
        return new self($task, $updatedById)->handle();
    }

    public function handle(): Task
    {
        return $this->__invoke();
    }

    public function execute(): Task
    {
        return $this->__invoke();
    }
}
