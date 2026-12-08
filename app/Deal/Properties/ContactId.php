<?php

declare(strict_types=1);

namespace App\Deal\Properties;

use App\Shared\Abstracts\AbstractUuid;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The person the deal is with, one of the company's contacts or anyone's.
 */
final class ContactId extends AbstractUuid
{
    public static function getName(): string
    {
        return 'contact_id';
    }

    /**
     * @return array<int, mixed>
     */
    public static function getValidationRulesForCreate(FormRequest $request): array
    {
        return ['nullable', 'uuid'];
    }
}
