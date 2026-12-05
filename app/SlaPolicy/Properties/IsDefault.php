<?php

declare(strict_types=1);

namespace App\SlaPolicy\Properties;

use Illuminate\Foundation\Http\FormRequest;
use Mom\Data\AbstractBoolean;

/**
 * Whether companies without a policy of their own are held to this one. A
 * team has at most one default.
 */
final class IsDefault extends AbstractBoolean
{
    public static function getName(): string
    {
        return 'is_default';
    }

    /**
     * @return array<int, mixed>
     */
    public static function getValidationRulesForCreate(FormRequest $request): array
    {
        return ['boolean'];
    }

    public function default(): bool
    {
        return false;
    }
}
