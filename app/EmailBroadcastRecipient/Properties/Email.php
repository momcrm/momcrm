<?php

declare(strict_types=1);

namespace App\EmailBroadcastRecipient\Properties;

use Mom\Data\AbstractString;

/**
 * The address it goes to, in lower case. A broadcast goes to an address
 * once, however many leads and contacts share it.
 */
final class Email extends AbstractString
{
    public static bool $includeInDatabaseUpdate = false;

    public static function getName(): string
    {
        return 'email';
    }
}
