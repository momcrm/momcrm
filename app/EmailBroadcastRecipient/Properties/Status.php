<?php

declare(strict_types=1);

namespace App\EmailBroadcastRecipient\Properties;

use App\EmailBroadcastRecipient\EmailBroadcastRecipientStatusEnum;
use Mom\Data\AbstractEnum;

/**
 * Whether the email has gone to them.
 */
final class Status extends AbstractEnum
{
    public static function getName(): string
    {
        return 'status';
    }

    public static function forEloquentFactoryValue(): string
    {
        return EmailBroadcastRecipientStatusEnum::Pending->value;
    }

    public function toNullableEnum(): ?EmailBroadcastRecipientStatusEnum
    {
        $value = $this->toValue();

        if ($value instanceof EmailBroadcastRecipientStatusEnum) {
            return $value;
        }

        return is_string($value) ? EmailBroadcastRecipientStatusEnum::tryFrom($value) : null;
    }

    public function toEnum(): EmailBroadcastRecipientStatusEnum
    {
        return $this->toNullableEnum() ?? EmailBroadcastRecipientStatusEnum::Pending;
    }
}
