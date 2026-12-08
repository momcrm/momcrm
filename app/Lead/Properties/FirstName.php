<?php

declare(strict_types=1);

namespace App\Lead\Properties;

use Illuminate\Foundation\Http\FormRequest;
use Mom\Data\AbstractString;

/**
 * The person's first name. A lead needs it unless it names an organisation.
 */
final class FirstName extends AbstractString
{
    public static function getName(): string
    {
        return 'first_name';
    }

    /**
     * @return array<int, mixed>
     */
    public static function getValidationRulesForCreate(FormRequest $request): array
    {
        return ['nullable', 'required_without:organization', 'string', 'max:255'];
    }
}
