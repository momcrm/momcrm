<?php

declare(strict_types=1);

namespace App\Deal\Properties;

use Illuminate\Foundation\Http\FormRequest;
use Mom\Data\AbstractInteger;

/**
 * How likely the deal is to be won, in percent. Moving it to a status
 * sets it to the status's own, and it can be changed afterwards.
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
