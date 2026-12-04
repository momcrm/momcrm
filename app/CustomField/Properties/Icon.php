<?php

declare(strict_types=1);

namespace App\CustomField\Properties;

use Illuminate\Foundation\Http\FormRequest;
use Mom\Data\AbstractString;

/**
 * The name of the icon shown beside a record link, from the frontend's icon
 * list; null for the icon of the object it links to.
 */
final class Icon extends AbstractString
{
    public static function getName(): string
    {
        return 'icon';
    }

    /**
     * @return array<int, mixed>
     */
    public static function getValidationRulesForCreate(FormRequest $request): array
    {
        return ['nullable', 'string', 'max:32'];
    }
}
