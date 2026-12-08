<?php

declare(strict_types=1);

namespace App\Lead\Properties;

use App\Shared\Abstracts\AbstractUuid;
use Illuminate\Foundation\Http\FormRequest;

/**
 * One of the team's lead statuses (App\Choice, list `lead_status`).
 */
final class StatusId extends AbstractUuid
{
    public static function getName(): string
    {
        return 'status_id';
    }

    /**
     * @return array<int, mixed>
     */
    public static function getValidationRulesForCreate(FormRequest $request): array
    {
        return ['nullable', 'uuid'];
    }
}
