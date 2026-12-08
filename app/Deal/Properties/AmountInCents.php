<?php

declare(strict_types=1);

namespace App\Deal\Properties;

use Illuminate\Foundation\Http\FormRequest;
use Mom\Data\AbstractInteger;

/**
 * What the deal is worth, in cents of its currency, when known.
 */
final class AmountInCents extends AbstractInteger
{
    public static function getName(): string
    {
        return 'amount_in_cents';
    }

    /**
     * @return array<int, mixed>
     */
    public static function getValidationRulesForCreate(FormRequest $request): array
    {
        return ['nullable', 'integer', 'min:0', 'max:9000000000000000'];
    }
}
