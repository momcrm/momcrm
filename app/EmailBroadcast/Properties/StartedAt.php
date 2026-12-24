<?php

declare(strict_types=1);

namespace App\EmailBroadcast\Properties;

use Mom\Data\AbstractDate;

/**
 * When sending began, which is when its recipients were picked.
 */
final class StartedAt extends AbstractDate
{
    public static bool $includeInEloquentFactory = false;

    public static function getName(): string
    {
        return 'started_at';
    }
}
