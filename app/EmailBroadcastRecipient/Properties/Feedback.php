<?php

declare(strict_types=1);

namespace App\EmailBroadcastRecipient\Properties;

use App\EmailBroadcastRecipient\EmailBroadcastRecipientFeedbackEnum;
use Mom\Data\AbstractString;

/**
 * What came back about the email after it was sent; null when nothing did.
 */
final class Feedback extends AbstractString
{
    public static bool $includeInEloquentFactory = false;

    public static function getName(): string
    {
        return 'feedback';
    }

    public function toFeedbackEnum(): ?EmailBroadcastRecipientFeedbackEnum
    {
        return EmailBroadcastRecipientFeedbackEnum::tryFrom((string) $this->toNullableString());
    }
}
