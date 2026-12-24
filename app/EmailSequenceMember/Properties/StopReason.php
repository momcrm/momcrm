<?php

declare(strict_types=1);

namespace App\EmailSequenceMember\Properties;

use App\EmailSequenceMember\EmailSequenceStopReasonEnum;
use Mom\Data\AbstractEnum;

/**
 * Why they were stopped before the end.
 */
final class StopReason extends AbstractEnum
{
    public static bool $includeInEloquentFactory = false;

    public static function getName(): string
    {
        return 'stop_reason';
    }

    public static function forEloquentFactoryValue(): string
    {
        return EmailSequenceStopReasonEnum::Left->value;
    }

    public function toNullableEnum(): ?EmailSequenceStopReasonEnum
    {
        $value = $this->toValue();

        if ($value instanceof EmailSequenceStopReasonEnum) {
            return $value;
        }

        return is_string($value) ? EmailSequenceStopReasonEnum::tryFrom($value) : null;
    }

    public function toEnum(): EmailSequenceStopReasonEnum
    {
        return $this->toNullableEnum() ?? EmailSequenceStopReasonEnum::Left;
    }
}
