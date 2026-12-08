<?php

declare(strict_types=1);

namespace App\Lead\Properties;

use Illuminate\Foundation\Http\FormRequest;
use Mom\Data\AbstractString;

/**
 * Why the lead was lost, in the team's words, beside the reason picked.
 */
final class LostNotes extends AbstractString
{
    public static function getName(): string
    {
        return 'lost_notes';
    }

    /**
     * @return array<int, mixed>
     */
    public static function getValidationRulesForCreate(FormRequest $request): array
    {
        return ['nullable', 'string', 'max:5000'];
    }
}
