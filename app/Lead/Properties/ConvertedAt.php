<?php

declare(strict_types=1);

namespace App\Lead\Properties;

use Mom\Data\AbstractDate;

/**
 * When the lead was converted into a deal; nothing while it is still a lead.
 */
final class ConvertedAt extends AbstractDate
{
    public static bool $includeInEloquentFactory = false;

    public static function getName(): string
    {
        return 'converted_at';
    }
}
