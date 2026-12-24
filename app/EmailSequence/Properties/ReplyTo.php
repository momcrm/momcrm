<?php

declare(strict_types=1);

namespace App\EmailSequence\Properties;

use Illuminate\Foundation\Http\FormRequest;
use Mom\Data\AbstractString;

/**
 * The address answers to its emails go to. Without one they go to the
 * address the app sends from.
 */
final class ReplyTo extends AbstractString
{
    public static function getName(): string
    {
        return 'reply_to';
    }

    /**
     * @return array<int, mixed>
     */
    public static function getValidationRulesForCreate(FormRequest $request): array
    {
        return ['nullable', 'string', 'email', 'max:255'];
    }
}
