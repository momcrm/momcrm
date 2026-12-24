<?php

declare(strict_types=1);

namespace App\EmailSequence\Properties;

use Mom\Data\AbstractDate;

/**
 * When it was first turned on. From then on its segment is fixed.
 */
final class StartedAt extends AbstractDate
{
    public static bool $includeInEloquentFactory = false;

    public static function getName(): string
    {
        return 'started_at';
    }
}
