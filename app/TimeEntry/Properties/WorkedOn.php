<?php

declare(strict_types=1);

namespace App\TimeEntry\Properties;

use App\Shared\Abstracts\AbstractDateOnly;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The day the work was done.
 */
final class WorkedOn extends AbstractDateOnly
{
    public static function getName(): string
    {
        return 'worked_on';
    }

    /**
     * @return array<int, mixed>
     */
    public static function getValidationRulesForCreate(FormRequest $request): array
    {
        return ['required', 'date'];
    }
}
