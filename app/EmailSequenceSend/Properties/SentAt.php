<?php

declare(strict_types=1);

namespace App\EmailSequenceSend\Properties;

use Mom\Data\AbstractDate;

/**
 * When the email was handed to the mail server.
 */
final class SentAt extends AbstractDate
{
    public static bool $includeInEloquentFactory = false;

    public static function getName(): string
    {
        return 'sent_at';
    }
}
