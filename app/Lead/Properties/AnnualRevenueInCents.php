<?php

declare(strict_types=1);

namespace App\Lead\Properties;

use Illuminate\Foundation\Http\FormRequest;
use Mom\Data\AbstractInteger;

/**
 * What the lead's organisation earns in a year, in cents of the team's
 * currency, when known.
 */
final class AnnualRevenueInCents extends AbstractInteger
{
    public static function getName(): string
    {
        return 'annual_revenue_in_cents';
    }

    /**
     * @return array<int, mixed>
     */
    public static function getValidationRulesForCreate(FormRequest $request): array
    {
        return ['nullable', 'integer', 'min:0', 'max:9000000000000000'];
    }
}
