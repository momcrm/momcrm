<?php

declare(strict_types=1);

namespace App\Lead\Properties;

use Illuminate\Foundation\Http\FormRequest;
use Mom\Data\AbstractString;

final class MobilePhone extends AbstractString
{
    public static function getName(): string
    {
        return 'mobile_phone';
    }

    /**
     * @return array<int, mixed>
     */
    public static function getValidationRulesForCreate(FormRequest $request): array
    {
        return ['nullable', 'string', 'max:50'];
    }
}
