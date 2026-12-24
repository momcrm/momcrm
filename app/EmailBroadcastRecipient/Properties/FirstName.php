<?php

declare(strict_types=1);

namespace App\EmailBroadcastRecipient\Properties;

use Mom\Data\AbstractString;

/**
 * Their first name when sending began, for merge fields.
 */
final class FirstName extends AbstractString
{
    public static bool $includeInDatabaseUpdate = false;

    public static function getName(): string
    {
        return 'first_name';
    }
}
