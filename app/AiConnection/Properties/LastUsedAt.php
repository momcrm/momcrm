<?php

declare(strict_types=1);

namespace App\AiConnection\Properties;

use Mom\Data\AbstractDate;

/**
 * When the app last asked for something, to the nearest minute. Empty until
 * it does.
 */
final class LastUsedAt extends AbstractDate
{
    public static bool $includeInEloquentFactory = false;

    public static function getName(): string
    {
        return 'last_used_at';
    }
}
