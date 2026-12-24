<?php

declare(strict_types=1);

namespace App\EmailPreference\Properties;

use Mom\Data\AbstractDate;

/**
 * When the status was last set.
 */
final class StatusChangedAt extends AbstractDate
{
    public static bool $includeInEloquentFactory = false;

    public static function getName(): string
    {
        return 'status_changed_at';
    }
}
