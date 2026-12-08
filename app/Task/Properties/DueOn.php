<?php

declare(strict_types=1);

namespace App\Task\Properties;

use App\Shared\Abstracts\AbstractDateOnly;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The day the task is due, if it has one.
 */
final class DueOn extends AbstractDateOnly
{
    public static function getName(): string
    {
        return 'due_on';
    }

    /**
     * @return array<int, mixed>
     */
    public static function getValidationRulesForCreate(FormRequest $request): array
    {
        return ['nullable', 'date'];
    }
}
