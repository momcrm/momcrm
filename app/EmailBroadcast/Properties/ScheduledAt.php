<?php

declare(strict_types=1);

namespace App\EmailBroadcast\Properties;

use Mom\Data\AbstractDate;

/**
 * When a scheduled broadcast starts going out.
 */
final class ScheduledAt extends AbstractDate
{
    public static bool $includeInEloquentFactory = false;

    public static function getName(): string
    {
        return 'scheduled_at';
    }
}
