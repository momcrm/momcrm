<?php

declare(strict_types=1);

namespace App\EmailBroadcastRecipient\Properties;

use App\EmailBroadcast\EmailFeedbackEnum;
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

    public function toFeedbackEnum(): ?EmailFeedbackEnum
    {
        return EmailFeedbackEnum::tryFrom((string) $this->toNullableString());
    }
}
