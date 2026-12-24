<?php

declare(strict_types=1);

namespace App\EmailScore\Properties;

use Mom\Data\AbstractString;

/**
 * The address the score is of, in lower case. Every lead and contact of the
 * team with that address shares it.
 */
final class Email extends AbstractString
{
    public static bool $includeInDatabaseUpdate = false;

    public static function getName(): string
    {
        return 'email';
    }
}
