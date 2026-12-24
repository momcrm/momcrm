<?php

declare(strict_types=1);

namespace App\EmailSequenceMember\Properties;

use Mom\Data\AbstractString;

/**
 * The address its emails go to, in lower case. An address goes through a
 * sequence once, however many leads and contacts share it.
 */
final class Email extends AbstractString
{
    public static bool $includeInDatabaseUpdate = false;

    public static function getName(): string
    {
        return 'email';
    }
}
