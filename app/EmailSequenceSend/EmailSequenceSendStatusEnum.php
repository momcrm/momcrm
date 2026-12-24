<?php

declare(strict_types=1);

namespace App\EmailSequenceSend;

use App\Shared\Traits\Enum;
use App\Shared\Traits\EnumOptions;

/**
 * Whether an email of a sequence went. One that is "sending" was taken to
 * be sent; if it stays so, whatever was sending it stopped part-way. One
 * that was "skipped" was never to go: the step's condition did not hold
 * for the person, who passed it by.
 */
enum EmailSequenceSendStatusEnum: string
{
    use Enum;
    use EnumOptions;

    case Sending = 'sending';
    case Sent = 'sent';
    case Failed = 'failed';
    case Skipped = 'skipped';

    public function label(): string
    {
        return match ($this) {
            self::Sending => 'Sending',
            self::Sent => 'Sent',
            self::Failed => 'Not sent',
            self::Skipped => 'Passed by',
        };
    }
}
