<?php

declare(strict_types=1);

namespace App\EmailBroadcast;

/**
 * What came back about a marketing email, of a broadcast or of a sequence,
 * after the mail server took it. It is kept
 * apart from whether the email was sent, as it can arrive before that is
 * written down.
 */
enum EmailFeedbackEnum: string
{
    case Bounced = 'bounced';
    case Complained = 'complained';

    public function label(): string
    {
        return match ($this) {
            self::Bounced => 'Bounced',
            self::Complained => 'Reported as spam',
        };
    }

    public function explanation(): string
    {
        return match ($this) {
            self::Bounced => (string) __('Their mail server turned it away for good.'),
            self::Complained => (string) __('They marked this email as spam.'),
        };
    }
}
