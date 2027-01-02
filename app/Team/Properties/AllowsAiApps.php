<?php

declare(strict_types=1);

namespace App\Team\Properties;

use Illuminate\Foundation\Http\FormRequest;
use Mom\Data\AbstractBoolean;

/**
 * Whether the team's members can connect AI apps to it. Off until the owner
 * turns it on: what an app looks up goes to the company that runs it.
 */
final class AllowsAiApps extends AbstractBoolean
{
    public static bool $includeInEloquentFactory = false;

    public static function getName(): string
    {
        return 'allows_ai_apps';
    }

    /**
     * @return array<int, mixed>
     */
    public static function getValidationRulesForUpdate(FormRequest $request): array
    {
        return ['required', 'boolean'];
    }

    public function default(): bool
    {
        return false;
    }
}
