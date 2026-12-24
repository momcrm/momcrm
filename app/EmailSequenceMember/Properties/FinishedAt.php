<?php

declare(strict_types=1);

namespace App\EmailSequenceMember\Properties;

use Mom\Data\AbstractDate;

/**
 * When they got the last email, or were stopped.
 */
final class FinishedAt extends AbstractDate
{
    public static bool $includeInEloquentFactory = false;

    public static function getName(): string
    {
        return 'finished_at';
    }
}
