<?php

declare(strict_types=1);

namespace App\Task\Properties;

use Illuminate\Foundation\Http\FormRequest;
use Mom\Data\AbstractString;

/**
 * More about the task, in plain text.
 */
final class Description extends AbstractString
{
    public static function getName(): string
    {
        return 'description';
    }

    /**
     * @return array<int, mixed>
     */
    public static function getValidationRulesForCreate(FormRequest $request): array
    {
        return ['nullable', 'string', 'max:5000'];
    }
}
