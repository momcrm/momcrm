<?php

declare(strict_types=1);

namespace App\EmailSequenceMember\Properties;

use Mom\Data\AbstractString;

/**
 * The organisation they were with when they joined, for merge fields.
 */
final class Company extends AbstractString
{
    public static bool $includeInDatabaseUpdate = false;

    public static function getName(): string
    {
        return 'company';
    }
}
