<?php

declare(strict_types=1);

namespace App\Lead\Properties;

use App\Lead\LeadEmployeesEnum;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Mom\Data\AbstractEnum;

/**
 * Roughly how many people work at the lead's organisation, when known.
 */
final class Employees extends AbstractEnum
{
    public static function getName(): string
    {
        return 'employees';
    }

    /**
     * @return array<int, mixed>
     */
    public static function getValidationRulesForCreate(FormRequest $request): array
    {
        return ['nullable', Rule::enum(LeadEmployeesEnum::class)];
    }

    public static function forEloquentFactoryValue(): ?string
    {
        return null;
    }

    public function toNullableEnum(): ?LeadEmployeesEnum
    {
        $value = $this->toValue();

        if ($value instanceof LeadEmployeesEnum) {
            return $value;
        }

        return is_string($value) ? LeadEmployeesEnum::tryFrom($value) : null;
    }

    public function toEnum(): LeadEmployeesEnum
    {
        return $this->toNullableEnum() ?? LeadEmployeesEnum::OneToTen;
    }
}
