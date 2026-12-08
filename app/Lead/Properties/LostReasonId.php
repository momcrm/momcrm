<?php

declare(strict_types=1);

namespace App\Lead\Properties;

use App\Shared\Abstracts\AbstractUuid;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Why the lead was lost: one of the team's lost reasons (App\Choice, list `lost_reason`).
 */
final class LostReasonId extends AbstractUuid
{
    public static function getName(): string
    {
        return 'lost_reason_id';
    }

    /**
     * @return array<int, mixed>
     */
    public static function getValidationRulesForCreate(FormRequest $request): array
    {
        return ['nullable', 'uuid'];
    }
}
