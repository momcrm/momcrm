<?php

declare(strict_types=1);

namespace App\Deal\Properties;

use App\Shared\Abstracts\AbstractDateOnly;

/**
 * When the deal was won or lost: set when it moves to a won or lost
 * status, and cleared when it moves back to an open one.
 */
final class ClosedOn extends AbstractDateOnly
{
    public static bool $includeInEloquentFactory = false;

    public static function getName(): string
    {
        return 'closed_on';
    }
}
