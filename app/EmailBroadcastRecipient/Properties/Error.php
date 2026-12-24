<?php

declare(strict_types=1);

namespace App\EmailBroadcastRecipient\Properties;

use Mom\Data\AbstractString;

/**
 * Why it was not sent to them, for people to read.
 */
final class Error extends AbstractString
{
    public static bool $includeInEloquentFactory = false;

    public static function getName(): string
    {
        return 'error';
    }
}
