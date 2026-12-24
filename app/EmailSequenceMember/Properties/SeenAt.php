<?php

declare(strict_types=1);

namespace App\EmailSequenceMember\Properties;

use Mom\Data\AbstractDate;

/**
 * When they were last found in the sequence's segment.
 */
final class SeenAt extends AbstractDate
{
    public static bool $includeInEloquentFactory = false;

    public static function getName(): string
    {
        return 'seen_at';
    }
}
