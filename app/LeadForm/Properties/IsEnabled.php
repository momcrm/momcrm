<?php

declare(strict_types=1);

namespace App\LeadForm\Properties;

use Illuminate\Foundation\Http\FormRequest;
use Mom\Data\AbstractBoolean;

/**
 * Whether the form takes leads; while off its address is not found.
 */
final class IsEnabled extends AbstractBoolean
{
    public static function getName(): string
    {
        return 'is_enabled';
    }

    /**
     * @return array<int, mixed>
     */
    public static function getValidationRulesForCreate(FormRequest $request): array
    {
        return ['required', 'boolean'];
    }

    public function default(): bool
    {
        return false;
    }
}
