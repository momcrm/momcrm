<?php

declare(strict_types=1);

namespace App\Task\Properties;

use Mom\Data\AbstractDate;

/**
 * When the task was done; nothing while it is open or was canceled.
 */
final class CompletedAt extends AbstractDate
{
    public static bool $includeInEloquentFactory = false;

    public static function getName(): string
    {
        return 'completed_at';
    }
}
