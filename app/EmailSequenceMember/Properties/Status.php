<?php

declare(strict_types=1);

namespace App\EmailSequenceMember\Properties;

use App\EmailSequenceMember\EmailSequenceMemberStatusEnum;
use Mom\Data\AbstractEnum;

/**
 * Whether they are still going through the sequence.
 */
final class Status extends AbstractEnum
{
    public static function getName(): string
    {
        return 'status';
    }

    public static function forEloquentFactoryValue(): string
    {
        return EmailSequenceMemberStatusEnum::Active->value;
    }

    public function toNullableEnum(): ?EmailSequenceMemberStatusEnum
    {
        $value = $this->toValue();

        if ($value instanceof EmailSequenceMemberStatusEnum) {
            return $value;
        }

        return is_string($value) ? EmailSequenceMemberStatusEnum::tryFrom($value) : null;
    }

    public function toEnum(): EmailSequenceMemberStatusEnum
    {
        return $this->toNullableEnum() ?? EmailSequenceMemberStatusEnum::Active;
    }
}
