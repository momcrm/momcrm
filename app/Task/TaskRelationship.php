<?php

declare(strict_types=1);

namespace App\Task;

use App\Shared\Traits\Enum;

enum TaskRelationship: string
{
    use Enum;

    case Assignee = 'assignee';
    case Subject = 'subject';
}
