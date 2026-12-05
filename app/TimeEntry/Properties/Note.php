<?php

declare(strict_types=1);

namespace App\TimeEntry\Properties;

use Illuminate\Foundation\Http\FormRequest;
use Mom\Data\AbstractString;

/**
 * What was done, in a line. Billed time carries it onto the invoice.
 */
final class Note extends AbstractString
{
    public static function getName(): string
    {
        return 'note';
    }

    /**
     * @return array<int, mixed>
     */
    public static function getValidationRulesForCreate(FormRequest $request): array
    {
        return ['nullable', 'string', 'max:200'];
    }
}
