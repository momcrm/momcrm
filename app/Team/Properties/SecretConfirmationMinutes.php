<?php

declare(strict_types=1);

namespace App\Team\Properties;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Mom\Data\AbstractInteger;

/**
 * How many minutes people can reveal the team's secrets after confirming
 * it's them, before they are asked again. Empty means the server's time.
 */
final class SecretConfirmationMinutes extends AbstractInteger
{
    /**
     * At most an hour: a browser left signed in can reveal secrets until it
     * runs out.
     */
    public const array OPTIONS = [5, 10, 15, 30, 60];

    public static bool $includeInEloquentFactory = false;

    public static function getName(): string
    {
        return 'secret_confirmation_minutes';
    }

    /**
     * @return array<int, mixed>
     */
    public static function getValidationRulesForUpdate(FormRequest $request): array
    {
        return ['present', 'nullable', 'integer', Rule::in(self::OPTIONS)];
    }
}
