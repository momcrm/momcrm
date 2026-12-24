<?php

declare(strict_types=1);

namespace App\Segment\Properties;

use Illuminate\Foundation\Http\FormRequest;
use Mom\Data\AbstractString;

/**
 * What the team calls the segment. No two of a team's segments share one.
 */
final class Name extends AbstractString
{
    public const int MAX_LENGTH = 100;

    public static function getName(): string
    {
        return 'name';
    }

    /**
     * @return array<int, mixed>
     */
    public static function getValidationRulesForCreate(FormRequest $request): array
    {
        return ['required', 'string', 'max:'.self::MAX_LENGTH];
    }
}
