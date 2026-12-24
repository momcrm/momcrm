<?php

declare(strict_types=1);

namespace App\EmailSequence\Properties;

use Mom\Data\AbstractDate;

/**
 * When its segment was last looked at for people who joined or left.
 */
final class CheckedAt extends AbstractDate
{
    public static bool $includeInEloquentFactory = false;

    public static function getName(): string
    {
        return 'checked_at';
    }
}
