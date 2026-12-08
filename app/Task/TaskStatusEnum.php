<?php

declare(strict_types=1);

namespace App\Task;

use App\Shared\Traits\Enum;
use App\Shared\Traits\EnumOptions;

/**
 * Where a task stands. Backlog, to do and in progress are still open; done
 * and canceled are closed.
 */
enum TaskStatusEnum: string
{
    use Enum;
    use EnumOptions;

    case Backlog = 'backlog';
    case Todo = 'todo';
    case InProgress = 'in_progress';
    case Done = 'done';
    case Canceled = 'canceled';

    public function label(): string
    {
        return match ($this) {
            self::Backlog => 'Backlog',
            self::Todo => 'To do',
            self::InProgress => 'In progress',
            self::Done => 'Done',
            self::Canceled => 'Canceled',
        };
    }

    public function isOpen(): bool
    {
        return ! in_array($this, [self::Done, self::Canceled], true);
    }

    /**
     * The statuses a task is still to be done in.
     *
     * @return list<string>
     */
    public static function openValues(): array
    {
        return array_values(array_map(
            fn (self $status): string => $status->value,
            array_filter(self::cases(), fn (self $status): bool => $status->isOpen()),
        ));
    }
}
