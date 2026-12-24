<?php

declare(strict_types=1);

namespace App\EmailBroadcastRecipient\Properties;

use Mom\Data\AbstractInteger;

/**
 * How many times a link in the email was followed.
 */
final class Clicks extends AbstractInteger
{
    public static bool $includeInEloquentFactory = false;

    public static function getName(): string
    {
        return 'clicks';
    }
}
