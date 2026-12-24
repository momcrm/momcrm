<?php

declare(strict_types=1);

namespace App\EmailBroadcastRecipient\Properties;

use Illuminate\Support\Str;
use Mom\Data\AbstractString;

/**
 * The secret part of the addresses that say this recipient opened the
 * email or followed a link in it.
 */
final class Token extends AbstractString
{
    public const int LENGTH = 40;

    public const string PATTERN = '[A-Za-z0-9]{40}';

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
