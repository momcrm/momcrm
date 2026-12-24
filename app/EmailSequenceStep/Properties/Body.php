<?php

declare(strict_types=1);

namespace App\EmailSequenceStep\Properties;

use Illuminate\Foundation\Http\FormRequest;
use Mom\Data\AbstractString;

/**
 * What the email says, written in Markdown. It may hold merge fields such
 * as {{first_name}}, which each person's own details take the place of.
 */
final class Body extends AbstractString
{
    public const int MAX_LENGTH = 50000;

    public static function getName(): string
    {
        return 'body';
    }

    /**
     * @return array<int, mixed>
     */
    public static function getValidationRulesForCreate(FormRequest $request): array
    {
        return ['required', 'string', 'max:'.self::MAX_LENGTH];
    }
}
