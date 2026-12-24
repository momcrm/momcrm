<?php

declare(strict_types=1);

namespace App\EmailSequence\Properties;

use App\EmailSequence\EmailSequenceStatusEnum;
use Mom\Data\AbstractEnum;

/**
 * Whether the sequence is being written, is on, or is paused.
 */
final class Status extends AbstractEnum
{
    public static function getName(): string
    {
        return 'status';
    }

    public static function forEloquentFactoryValue(): string
    {
        return EmailSequenceStatusEnum::Draft->value;
    }

    public function toNullableEnum(): ?EmailSequenceStatusEnum
    {
        $value = $this->toValue();

        if ($value instanceof EmailSequenceStatusEnum) {
            return $value;
        }

        return is_string($value) ? EmailSequenceStatusEnum::tryFrom($value) : null;
    }

    public function toEnum(): EmailSequenceStatusEnum
    {
        return $this->toNullableEnum() ?? EmailSequenceStatusEnum::Draft;
    }
}
