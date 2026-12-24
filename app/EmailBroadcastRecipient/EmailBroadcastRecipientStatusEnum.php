<?php

declare(strict_types=1);

namespace App\EmailBroadcastRecipient;

use App\Shared\Traits\Enum;
use App\Shared\Traits\EnumOptions;

/**
 * Whether a broadcast has gone to one of its recipients. Sending is what a
 * recipient is while their email is being handed to the mail server: one
 * left that way was cut short, and is never tried again, so nobody gets the
 * same email twice.
 */
enum EmailBroadcastRecipientStatusEnum: string
{
    use Enum;
    use EnumOptions;

    case Pending = 'pending';
    case Sending = 'sending';
    case Sent = 'sent';
    case Failed = 'failed';
    case Skipped = 'skipped';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Waiting',
            self::Sending => 'Sending',
            self::Sent => 'Sent',
            self::Failed => 'Not sent',
            self::Skipped => 'Skipped',
        };
    }
}
