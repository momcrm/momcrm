<?php

declare(strict_types=1);

namespace App\EmailSequenceSend\Properties;

use App\EmailSequenceSend\EmailSequenceSendStatusEnum;
use Mom\Data\AbstractEnum;

/**
 * Whether the email went.
 */
final class Status extends AbstractEnum
{
    public static function getName(): string
    {
        return 'status';
    }

    public static function forEloquentFactoryValue(): string
    {
        return EmailSequenceSendStatusEnum::Sent->value;
    }

    public function toNullableEnum(): ?EmailSequenceSendStatusEnum
    {
        $value = $this->toValue();

        if ($value instanceof EmailSequenceSendStatusEnum) {
            return $value;
        }

        return is_string($value) ? EmailSequenceSendStatusEnum::tryFrom($value) : null;
    }

    public function toEnum(): EmailSequenceSendStatusEnum
    {
        return $this->toNullableEnum() ?? EmailSequenceSendStatusEnum::Sending;
    }
}
