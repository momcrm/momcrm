<?php

declare(strict_types=1);

namespace App\EmailSequenceStep\Properties;

use Illuminate\Foundation\Http\FormRequest;
use Mom\Data\AbstractString;

/**
 * The email's subject line.
 */
final class Subject extends AbstractString
{
    public const int MAX_LENGTH = 200;

    public static function getName(): string
    {
        return 'subject';
    }

    /**
     * @return array<int, mixed>
     */
    public static function getValidationRulesForCreate(FormRequest $request): array
    {
        return ['required', 'string', 'max:'.self::MAX_LENGTH];
    }
}
