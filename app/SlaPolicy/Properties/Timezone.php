<?php

declare(strict_types=1);

namespace App\SlaPolicy\Properties;

use Illuminate\Foundation\Http\FormRequest;
use Mom\Data\AbstractString;

/**
 * The time zone the work schedule's hours are in, such as Australia/Perth.
 */
final class Timezone extends AbstractString
{
    public static function getName(): string
    {
        return 'timezone';
    }

    /**
     * @return array<int, mixed>
     */
    public static function getValidationRulesForCreate(FormRequest $request): array
    {
        return ['required', 'timezone:all'];
    }
}
