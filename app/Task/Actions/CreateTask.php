<?php

declare(strict_types=1);

namespace App\Task\Actions;

use App\Task\Notifications\TaskAssignedNotification;
use App\Task\Properties\Id;
use App\Task\Task;
use App\Task\TaskEloquentModel;
use App\Task\TaskStatusEnum;
use App\User\UserEloquentModel;
use Illuminate\Support\Facades\DB;

/**
 * Adds a task to a lead or a deal. One added already done is done now,
 * and the person it is for is told, unless they added it themselves.
 */
final readonly class CreateTask
{
    public function __construct(
        private Task $task,
    ) {}

    public function __invoke(): Task
    {
        return DB::transaction(function (): Task {
            if ($this->task->getId()->isNull()) {
                $this->task->setId(Id::generate());
            }

            $this->task->setCompletedAt($this->task->getStatus()->toEnum() === TaskStatusEnum::Done ? now() : null);

            $model = TaskEloquentModel::query()->create($this->task->forDatabaseCreate());
            $task = Task::fromEloquentModel($model->refresh());

            $assigneeId = $task->getAssigneeId()->toNullableString();
            $createdById = $task->getCreatedById()->toNullableString();

            if ($assigneeId !== null && $assigneeId !== $createdById) {
                UserEloquentModel::query()->find($assigneeId)?->notify(new TaskAssignedNotification(
                    $model,
                    $createdById === null ? null : UserEloquentModel::query()->find($createdById),
                ));
            }

            return $task;
        });
    }

    public static function fromTask(Task $task): Task
    {
        return new self($task)->handle();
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
