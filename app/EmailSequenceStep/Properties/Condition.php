<?php

declare(strict_types=1);

namespace App\EmailSequenceStep\Properties;

use App\EmailSequenceStep\EmailSequenceStepConditionEnum;
use Mom\Data\AbstractEnum;

/**
 * Who of the people reaching the step are sent it. Without one, everyone
 * is; the others pass it by.
 */
final class Condition extends AbstractEnum
{
    public static bool $includeInEloquentFactory = false;

    public static function getName(): string
    {
        return 'condition';
    }

    public static function forEloquentFactoryValue(): string
    {
        return EmailSequenceStepConditionEnum::Opened->value;
    }

    public function toNullableEnum(): ?EmailSequenceStepConditionEnum
    {
        $value = $this->toValue();

        if ($value instanceof EmailSequenceStepConditionEnum) {
            return $value;
        }

        return is_string($value) ? EmailSequenceStepConditionEnum::tryFrom($value) : null;
    }

    public function toEnum(): EmailSequenceStepConditionEnum
    {
        return $this->toNullableEnum() ?? EmailSequenceStepConditionEnum::Opened;
    }
}
