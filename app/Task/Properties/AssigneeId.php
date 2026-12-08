<?php

declare(strict_types=1);

namespace App\Task\Properties;

use App\Shared\Abstracts\AbstractUuid;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The team member the task is for.
 */
final class AssigneeId extends AbstractUuid
{
    public static function getName(): string
    {
        return 'assignee_id';
    }

    /**
     * @return array<int, mixed>
     */
    public static function getValidationRulesForCreate(FormRequest $request): array
    {
        return ['nullable', 'uuid'];
    }
}
