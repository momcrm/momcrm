<?php

declare(strict_types=1);

namespace App\LeadForm\Properties;

use Illuminate\Support\Str;
use Mom\Data\AbstractString;

/**
 * The secret part of the form's public address. Making a new one stops the
 * old address working.
 */
final class Token extends AbstractString
{
    public const int LENGTH = 32;

    public const string PATTERN = '[A-Za-z0-9]{32}';

    public static function getName(): string
    {
        return 'token';
    }

    public static function generate(): string
    {
        return Str::random(self::LENGTH);
    }
}
