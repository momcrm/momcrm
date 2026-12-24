<?php

declare(strict_types=1);

namespace App\EmailSequenceStep\Properties;

use Illuminate\Foundation\Http\FormRequest;
use Mom\Data\AbstractInteger;

/**
 * How long after the step before it this one is sent, in minutes; for the
 * first step, how long after the person joined.
 */
final class DelayMinutes extends AbstractInteger
{
    /**
     * A year. A wait longer than that is a mistake.
     */
    public const int MAX = 525600;

    public static function getName(): string
    {
        return 'delay_minutes';
    }

    /**
     * @return array<int, mixed>
     */
    public static function getValidationRulesForCreate(FormRequest $request): array
    {
        return ['required', 'integer', 'min:0', 'max:'.self::MAX];
    }
}
