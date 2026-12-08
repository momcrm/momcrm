<?php

declare(strict_types=1);

namespace App\Task\Properties;

use Illuminate\Foundation\Http\FormRequest;
use Mom\Data\AbstractString;

/**
 * What is to be done, such as "Send the proposal".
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
        return ['required', 'string', 'max:255'];
    }
}
