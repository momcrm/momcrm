<?php

declare(strict_types=1);

namespace App\Task\Actions;

use App\Task\Task;
use App\Task\TaskEloquentModel;
use App\Team\Scopes\CurrentTeamScope;

final readonly class DeleteTask
{
    public function __construct(
        private Task $task,
    ) {}

    public function __invoke(): void
    {
        TaskEloquentModel::query()
            ->withoutGlobalScope(CurrentTeamScope::class)
            ->find($this->task->getId()->toString())
            ?->delete();
    }

    public static function fromTask(Task $task): void
    {
        new self($task)->handle();
    }

    public function handle(): void
    {
        $this->__invoke();
    }

    public function execute(): void
    {
        $this->__invoke();
    }
}
