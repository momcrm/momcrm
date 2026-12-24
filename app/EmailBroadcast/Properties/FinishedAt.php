<?php

declare(strict_types=1);

namespace App\EmailBroadcast\Properties;

use Mom\Data\AbstractDate;

/**
 * When the last recipient was sent to, or sending was cancelled.
 */
final class FinishedAt extends AbstractDate
{
    public static bool $includeInEloquentFactory = false;

    public static function getName(): string
    {
        return 'finished_at';
    }
}
