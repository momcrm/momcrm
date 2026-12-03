<?php

declare(strict_types=1);

namespace App\UpdateConnection\Properties;

use App\Release\UpdateMethodEnum;
use Mom\Data\AbstractEnum;

final class Method extends AbstractEnum
{
    public static bool $includeInDatabaseUpdate = false;

    public static function getName(): string
    {
        return 'method';
    }

    public static function forEloquentFactoryValue(): string
    {
        return UpdateMethodEnum::Railway->value;
    }

    public function toNullableEnum(): ?UpdateMethodEnum
    {
        $value = $this->toValue();

        if ($value instanceof UpdateMethodEnum) {
            return $value;
        }

        return is_string($value) ? UpdateMethodEnum::tryFrom($value) : null;
    }

    public function toEnum(): UpdateMethodEnum
    {
        return $this->toNullableEnum() ?? UpdateMethodEnum::Railway;
    }
}
