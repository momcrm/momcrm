<?php

declare(strict_types=1);

namespace App\Choice\Properties;

use Illuminate\Foundation\Http\FormRequest;
use Mom\Data\AbstractInteger;

/**
 * How likely, in percent, a deal in this status is to be won. Only the
 * lists that weigh their records by it have one, such as deal statuses.
 */
final class Probability extends AbstractInteger
{
    public static function getName(): string
    {
        return 'probability';
    }

    /**
     * @return array<int, mixed>
     */
    public static function getValidationRulesForCreate(FormRequest $request): array
    {
        return ['nullable', 'integer', 'min:0', 'max:100'];
    }
}
