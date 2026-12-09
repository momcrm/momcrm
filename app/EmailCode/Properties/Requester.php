<?php

declare(strict_types=1);

namespace App\EmailCode\Properties;

use Mom\Data\AbstractString;

/**
 * The browser that asked for the code, as EmailCodeRequester names it.
 */
final class Requester extends AbstractString
{
    public static bool $includeInArray = false;

    public static bool $includeInResponse = false;

    public static function getName(): string
    {
        return 'requester';
    }
}
