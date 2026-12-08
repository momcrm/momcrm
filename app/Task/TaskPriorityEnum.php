<?php

declare(strict_types=1);

namespace App\Task;

use App\Shared\Traits\Enum;
use App\Shared\Traits\EnumOptions;

/**
 * How much a task matters next to the others.
 */
enum TaskPriorityEnum: string
{
    use Enum;
    use EnumOptions;

    case Low = 'low';
    case Medium = 'medium';
    case High = 'high';

    public function label(): string
    {
        return match ($this) {
            self::Low => 'Low',
            self::Medium => 'Medium',
            self::High => 'High',
        };
    }
}
