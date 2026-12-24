<?php

declare(strict_types=1);

namespace App\EmailBroadcastRecipient\Properties;

use Mom\Data\AbstractDate;

/**
 * When they first opened the email, as far as its picture tells.
 */
final class OpenedAt extends AbstractDate
{
    public static bool $includeInEloquentFactory = false;

    public static function getName(): string
    {
        return 'opened_at';
    }
}
