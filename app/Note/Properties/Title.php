<?php

declare(strict_types=1);

namespace App\Note\Properties;

use Illuminate\Foundation\Http\FormRequest;
use Mom\Data\AbstractString;

/**
 * What the note is about, such as "Call with Ada"; notes may have none.
 */
final class Title extends AbstractString
{
    public static function getName(): string
    {
        return 'title';
    }

    /**
     * @return array<int, mixed>
     */
    public static function getValidationRulesForCreate(FormRequest $request): array
    {
        return ['nullable', 'string', 'max:255'];
    }
}
