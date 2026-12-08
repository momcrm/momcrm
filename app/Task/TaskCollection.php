<?php

declare(strict_types=1);

namespace App\Task;

use App\Shared\Abstracts\AbstractDataCollection;

/**
 * @extends AbstractDataCollection<int, Task>
 */
final class TaskCollection extends AbstractDataCollection
{
    public static function dataClass(): string
    {
        return Task::class;
    }

    /**
     * Each task as the lead and deal pages list it, in order.
     *
     * @return list<array{id: string, title: string, description: ?string, status: string, priority: string, due_on: ?string, assignee_id: ?string, completed_at: ?string, created_at: ?string}>
     */
    public function toListItems(): array
    {
        return array_values($this->map(fn (Task $task): array => $task->toListItem())->all());
    }
}
