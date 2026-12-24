<?php

declare(strict_types=1);

namespace App\EmailPreference\Properties;

use App\EmailPreference\EmailPreferenceSourceEnum;
use Mom\Data\AbstractEnum;

/**
 * Who last set the status: the person themselves, or someone in the team.
 */
final class Source extends AbstractEnum
{
    public static function getName(): string
    {
        return 'source';
    }

    public static function forEloquentFactoryValue(): ?string
    {
        return null;
    }

    public function toNullableEnum(): ?EmailPreferenceSourceEnum
    {
        $value = $this->toValue();

        if ($value instanceof EmailPreferenceSourceEnum) {
            return $value;
        }

        return is_string($value) ? EmailPreferenceSourceEnum::tryFrom($value) : null;
    }

    public function toEnum(): EmailPreferenceSourceEnum
    {
        return $this->toNullableEnum() ?? EmailPreferenceSourceEnum::Staff;
    }
}
