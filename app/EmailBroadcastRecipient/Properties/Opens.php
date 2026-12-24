<?php

declare(strict_types=1);

namespace App\EmailBroadcastRecipient\Properties;

use Mom\Data\AbstractInteger;

/**
 * How many times the email was opened.
 */
final class Opens extends AbstractInteger
{
    public static bool $includeInEloquentFactory = false;

    public static function getName(): string
    {
        return 'opens';
    }
}
