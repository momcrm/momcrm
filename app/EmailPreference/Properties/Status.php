<?php

declare(strict_types=1);

namespace App\EmailPreference\Properties;

use App\EmailPreference\EmailPreferenceStatusEnum;
use Mom\Data\AbstractEnum;

/**
 * What the person said about marketing emails; empty while they have said
 * nothing either way.
 */
final class Status extends AbstractEnum
{
    public static function getName(): string
    {
        return 'status';
    }

    public static function forEloquentFactoryValue(): ?string
    {
        return null;
    }

    public function toNullableEnum(): ?EmailPreferenceStatusEnum
    {
        $value = $this->toValue();

        if ($value instanceof EmailPreferenceStatusEnum) {
            return $value;
        }

        return is_string($value) ? EmailPreferenceStatusEnum::tryFrom($value) : null;
    }

    public function toEnum(): EmailPreferenceStatusEnum
    {
        return $this->toNullableEnum() ?? EmailPreferenceStatusEnum::Subscribed;
    }
}
