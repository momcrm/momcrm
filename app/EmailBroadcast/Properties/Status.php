<?php

declare(strict_types=1);

namespace App\EmailBroadcast\Properties;

use App\EmailBroadcast\EmailBroadcastStatusEnum;
use Mom\Data\AbstractEnum;

/**
 * Where the broadcast is between being written and having gone out.
 */
final class Status extends AbstractEnum
{
    public static function getName(): string
    {
        return 'status';
    }

    public static function forEloquentFactoryValue(): string
    {
        return EmailBroadcastStatusEnum::Draft->value;
    }

    public function toNullableEnum(): ?EmailBroadcastStatusEnum
    {
        $value = $this->toValue();

        if ($value instanceof EmailBroadcastStatusEnum) {
            return $value;
        }

        return is_string($value) ? EmailBroadcastStatusEnum::tryFrom($value) : null;
    }

    public function toEnum(): EmailBroadcastStatusEnum
    {
        return $this->toNullableEnum() ?? EmailBroadcastStatusEnum::Draft;
    }
}
