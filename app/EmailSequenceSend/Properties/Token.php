<?php

declare(strict_types=1);

namespace App\EmailSequenceSend\Properties;

use Illuminate\Support\Str;
use Mom\Data\AbstractString;

/**
 * The secret part of the addresses that say this email was opened or a
 * link in it followed.
 */
final class Token extends AbstractString
{
    public const int LENGTH = 40;

    public static bool $includeInDatabaseUpdate = false;

    public static bool $includeInArray = false;

    public static bool $includeInResponse = false;

    public static function getName(): string
    {
        return 'token';
    }

    public static function generate(): string
    {
        return Str::random(self::LENGTH);
    }
}
