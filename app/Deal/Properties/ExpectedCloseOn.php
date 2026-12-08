<?php

declare(strict_types=1);

namespace App\Deal\Properties;

use App\Shared\Abstracts\AbstractDateOnly;
use Illuminate\Foundation\Http\FormRequest;

/**
 * When the deal is expected to be won or lost.
 */
final class ExpectedCloseOn extends AbstractDateOnly
{
    public static function getName(): string
    {
        return 'expected_close_on';
    }

    /**
     * @return array<int, mixed>
     */
    public static function getValidationRulesForCreate(FormRequest $request): array
    {
        return ['nullable', 'date'];
    }
}
