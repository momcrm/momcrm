<?php

declare(strict_types=1);

namespace App\EmailSequenceMember\Properties;

use Mom\Data\AbstractString;

/**
 * Their last name when they joined, for merge fields.
 */
final class LastName extends AbstractString
{
    public static bool $includeInDatabaseUpdate = false;

    public static function getName(): string
    {
        return 'last_name';
    }
}
