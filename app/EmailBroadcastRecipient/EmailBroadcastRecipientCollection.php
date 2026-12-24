<?php

declare(strict_types=1);

namespace App\EmailBroadcastRecipient;

use App\Shared\Abstracts\AbstractDataCollection;

/**
 * @extends AbstractDataCollection<int, EmailBroadcastRecipient>
 */
final class EmailBroadcastRecipientCollection extends AbstractDataCollection
{
    public static function dataClass(): string
    {
        return EmailBroadcastRecipient::class;
    }
}
