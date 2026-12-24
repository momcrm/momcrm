<?php

declare(strict_types=1);

namespace App\EmailSequenceSend\Properties;

use Mom\Data\AbstractString;

/**
 * Why it did not go, for people to read.
 */
final class Error extends AbstractString
{
    public static bool $includeInEloquentFactory = false;

    public static function getName(): string
    {
        return 'error';
    }
}
