<?php

declare(strict_types=1);

namespace App\Deal\Properties;

use App\Shared\Abstracts\AbstractUuid;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Where the deal came from: one of the team's lead sources (App\Choice, list `lead_source`).
 */
final class SourceId extends AbstractUuid
{
    public static function getName(): string
    {
        return 'source_id';
    }

    /**
     * @return array<int, mixed>
     */
    public static function getValidationRulesForCreate(FormRequest $request): array
    {
        return ['nullable', 'uuid'];
    }
}
