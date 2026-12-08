<?php

declare(strict_types=1);

namespace App\LeadForm\Properties;

use Illuminate\Foundation\Http\FormRequest;
use Mom\Data\AbstractString;

/**
 * What whoever filled in the form reads once it is sent; a plain thank you
 * when empty.
 */
final class ThankYouMessage extends AbstractString
{
    public static bool $includeInEloquentFactory = false;

    public static function getName(): string
    {
        return 'thank_you_message';
    }

    /**
     * @return array<int, mixed>
     */
    public static function getValidationRulesForCreate(FormRequest $request): array
    {
        return ['nullable', 'string', 'max:1000'];
    }
}
